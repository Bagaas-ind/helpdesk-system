<?php

namespace App\Services;

use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Stores uploads on the PRIVATE disk with random names. The real content type is detected from
 * the file bytes (finfo), must match the extension allow-list, and the client-supplied name is
 * only kept as sanitized display text – it never touches the filesystem path.
 *
 * Reliability contract (all-or-nothing):
 *  1. Every file is validated BEFORE anything is written.
 *  2. Every write result is checked; a failed write aborts the whole batch.
 *  3. Database rows are created inside ONE transaction, after all files are on disk.
 *  4. If anything fails, every file written by this call is deleted again (no orphan files)
 *     and no attachment row is committed (no dangling metadata).
 *
 * Callers that need the attachments to be atomic with another record (e.g. a comment) use
 * stage() + persistStaged() + discard() so they can share their own transaction.
 */
class AttachmentService
{
    public function __construct(private AuditLogger $audit) {}

    /**
     * Validate, write and persist a batch atomically.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, TicketAttachment>
     */
    public function storeMany(Ticket $ticket, User $uploader, array $files, ?TicketComment $comment = null, bool $internal = false): array
    {
        if ($files === []) {
            return [];
        }

        $staged = $this->stage($ticket, $uploader, $files);

        try {
            return DB::transaction(fn () => $this->persistStaged($ticket, $uploader, $staged, $comment, $internal));
        } catch (Throwable $e) {
            $this->discard($staged);
            throw $e;
        }
    }

    public function store(Ticket $ticket, User $uploader, UploadedFile $file, ?TicketComment $comment = null, bool $internal = false): TicketAttachment
    {
        return $this->storeMany($ticket, $uploader, [$file], $comment, $internal)[0];
    }

    /**
     * Step 1 – authorize, validate every file, then write them all to the private disk.
     * Nothing is written unless ALL files are valid; if a write fails, files already written
     * by this call are removed and a ValidationException is thrown.
     *
     * @param  array<int, UploadedFile>  $files
     * @return array<int, array{disk:string, path:string, original_name:string, mime_type:string, size:int}>
     */
    public function stage(Ticket $ticket, User $uploader, array $files): array
    {
        // Same rule as the controller (TicketPolicy::upload), evaluated for the CURRENT database state of the
        // uploader (role/active) – safe when called from any entry point with a possibly stale User object.
        $uploader = $this->freshUploader($uploader);
        if (! Gate::forUser($uploader)->allows('upload', $ticket)) {
            abort(403, __('messages.errors.forbidden'));
        }

        $disk = (string) config('helpdesk.uploads.disk');
        $maxFiles = (int) config('helpdesk.uploads.max_files');
        if (count($files) > $maxFiles) {
            throw ValidationException::withMessages(['attachments' => __('messages.errors.upload_failed')]);
        }

        // Validate everything first so a bad 3rd file cannot leave the first two behind.
        $validated = [];
        foreach (array_values($files) as $i => $file) {
            if (! $file instanceof UploadedFile) {
                throw ValidationException::withMessages(['attachments.'.$i => __('messages.errors.upload_failed')]);
            }
            $validated[] = $this->validateFile($file, $i);
        }

        $staged = [];
        foreach ($validated as $item) {
            ['file' => $file, 'ext' => $ext, 'mime' => $mime] = $item;
            $path = 'tickets/'.$ticket->id.'/'.Str::random(40).'.'.$ext; // random, extension from allow-list only

            try {
                $written = Storage::disk($disk)->putFileAs(dirname($path), $file, basename($path));
            } catch (Throwable $e) {
                report($e);
                $written = false;
            }

            if ($written === false || $written === null || $written === '') {
                $this->discard($staged);
                throw ValidationException::withMessages(['attachments' => __('messages.errors.upload_failed')]);
            }

            $staged[] = [
                'disk' => $disk,
                'path' => $path,
                'original_name' => $this->safeName($file->getClientOriginalName()),
                'mime_type' => $mime,
                'size' => (int) $file->getSize(),
            ];
        }

        return $staged;
    }

    /**
     * Step 2 – create the metadata rows + audit entries. Must run inside a DB transaction
     * (storeMany opens one; other callers pass their own). Throws on any failure so the
     * surrounding transaction rolls back every row.
     *
     * @param  array<int, array{disk:string, path:string, original_name:string, mime_type:string, size:int}>  $staged
     * @return array<int, TicketAttachment>
     */
    public function persistStaged(Ticket $ticket, User $uploader, array $staged, ?TicketComment $comment = null, bool $internal = false): array
    {
        $uploader = $this->freshUploader($uploader); // is_internal depends on the uploader's CURRENT role
        $saved = [];
        foreach ($staged as $meta) {
            $attachment = new TicketAttachment($meta);
            $attachment->forceFill([
                'ticket_id' => $ticket->id,
                'comment_id' => $comment?->id,
                'uploaded_by_id' => $uploader->id,
                'is_internal' => $internal && $uploader->isStaff(),
            ])->save();

            $this->audit->log('attachment.uploaded', $uploader, $ticket, ['attachment_id' => $attachment->id, 'name' => $attachment->original_name]);
            $saved[] = $attachment;
        }

        return $saved;
    }

    /**
     * Remove staged files after a failure. Best effort: a failed delete is reported to the log
     * but never masks the original error.
     *
     * @param  array<int, array{disk:string, path:string}>  $staged
     */
    public function discard(array $staged): void
    {
        foreach ($staged as $meta) {
            try {
                Storage::disk($meta['disk'])->delete($meta['path']);
            } catch (Throwable $e) {
                report($e);
            }
        }
    }

    /** Re-reads the uploader; unknown or deactivated accounts are refused (403). */
    private function freshUploader(User $uploader): User
    {
        $fresh = $uploader->exists ? User::query()->find($uploader->getKey()) : null;
        if (! $fresh || ! $fresh->is_active) {
            abort(403, __('messages.errors.forbidden'));
        }

        return $fresh;
    }

    /** @return array{file: UploadedFile, ext: string, mime: string} */
    private function validateFile(UploadedFile $file, int $index): array
    {
        $key = 'attachments.'.$index;
        if (! $file->isValid()) {
            throw ValidationException::withMessages([$key => __('messages.errors.upload_failed')]);
        }
        $allowed = config('helpdesk.uploads.allowed');
        $ext = strtolower($file->getClientOriginalExtension());
        $mime = $this->detectMime($file);

        if (! isset($allowed[$ext]) || ! in_array($mime, $allowed[$ext], true)) {
            throw ValidationException::withMessages([$key => __('messages.errors.file_type_not_allowed')]);
        }
        if ($file->getSize() > config('helpdesk.uploads.max_kb') * 1024) {
            throw ValidationException::withMessages([$key => __('messages.errors.file_too_large', ['max' => config('helpdesk.uploads.max_kb') / 1024])]);
        }

        return ['file' => $file, 'ext' => $ext, 'mime' => $mime];
    }

    public function detectMime(UploadedFile $file): string
    {
        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file->getRealPath());

        // libmagic reports very short plain-text files (e.g. one character) as octet-stream. For text-type
        // extensions only, accept them if the first 8 KB are valid UTF-8 without control/NUL bytes.
        if (in_array($mime, ['application/octet-stream', 'application/x-empty', 'inode/x-empty'], true)
            && in_array(strtolower($file->getClientOriginalExtension()), ['txt', 'log', 'csv'], true)) {
            $head = (string) file_get_contents($file->getRealPath(), false, null, 0, 8192);
            if ($head !== '' && mb_check_encoding($head, 'UTF-8') && ! preg_match('/[\x00-\x08\x0E-\x1F]/', $head)) {
                return 'text/plain';
            }
        }

        return $mime;
    }

    public function safeName(string $name): string
    {
        $name = basename(str_replace('\\', '/', $name));
        $name = preg_replace('/[\x00-\x1F\x7F<>:"|?*]+/u', '', $name) ?? '';
        $name = trim($name, ". \t\n\r");

        return $name === '' ? 'file' : mb_substr($name, 0, 150);
    }
}
