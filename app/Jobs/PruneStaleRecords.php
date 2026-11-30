<?php

namespace App\Jobs;

use App\Models\OtpVerification;
use App\Models\TechnicianInvitation;
use App\Models\Ticket;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Throwable;

/** Housekeeping: removes spent OTPs, dead invitations, stale notifications, and purges old soft-deleted tickets (and their stored files) from storage. Audit logs are NEVER pruned. */
class PruneStaleRecords implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function handle(): void
    {
        OtpVerification::where(fn ($q) => $q->whereNotNull('consumed_at')->orWhere('expires_at', '<', now()))->where('updated_at', '<', now()->subDay())->delete();
        TechnicianInvitation::where(fn ($q) => $q->whereNotNull('revoked_at')->orWhere('expires_at', '<', now()->subDays(30)))->where('updated_at', '<', now()->subDays(30))->delete();
        DB::table('notifications')->whereNotNull('read_at')->where('read_at', '<', now()->subDays(90))->delete();

        // Permanently purge tickets soft-deleted more than 90 days ago. Their uploaded files are
        // removed from the (private) uploads disk first so the storage does not grow forever.
        Ticket::onlyTrashed()
            ->where('deleted_at', '<', now()->subDays(90))
            ->chunkById(100, function ($tickets) {
                $disk = (string) config('helpdesk.uploads.disk');

                foreach ($tickets as $ticket) {
                    try {
                        $paths = $ticket->attachments()->pluck('path')->all();
                        if ($paths !== []) {
                            Storage::disk($disk)->delete($paths);
                        }
                    } catch (Throwable $e) {
                        report($e); // a failed file delete must not stop the housekeeping run
                    }

                    try {
                        $ticket->forceDelete(); // child rows cascade via foreign keys
                    } catch (Throwable $e) {
                        report($e);
                    }
                }
            });
    }
}
