<?php

namespace App\Rules;

use App\Services\AttachmentService;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Http\UploadedFile;

/** Validates extension allow-list + real (finfo) MIME type + size for one uploaded file. */
class AllowedUpload implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! $value instanceof UploadedFile || ! $value->isValid()) {
            $fail(__('messages.errors.upload_failed'));

            return;
        }
        $allowed = config('helpdesk.uploads.allowed');
        $ext = strtolower($value->getClientOriginalExtension());
        $mime = app(AttachmentService::class)->detectMime($value);

        if (! isset($allowed[$ext]) || ! in_array($mime, $allowed[$ext], true)) {
            $fail(__('messages.errors.file_type_not_allowed'));
        } elseif ($value->getSize() > config('helpdesk.uploads.max_kb') * 1024) {
            $fail(__('messages.errors.file_too_large', ['max' => config('helpdesk.uploads.max_kb') / 1024]));
        }
    }
}
