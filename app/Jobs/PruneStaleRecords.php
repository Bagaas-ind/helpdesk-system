<?php

namespace App\Jobs;

use App\Models\OtpVerification;
use App\Models\TechnicianInvitation;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\DB;

/** Housekeeping: removes spent OTPs, dead invitations and stale notifications. Audit logs are NEVER pruned. */
class PruneStaleRecords implements ShouldQueue
{
    use Dispatchable, Queueable;

    public function handle(): void
    {
        OtpVerification::where(fn ($q) => $q->whereNotNull('consumed_at')->orWhere('expires_at', '<', now()))->where('updated_at', '<', now()->subDay())->delete();
        TechnicianInvitation::where(fn ($q) => $q->whereNotNull('revoked_at')->orWhere('expires_at', '<', now()->subDays(30)))->where('updated_at', '<', now()->subDays(30))->delete();
        DB::table('notifications')->whereNotNull('read_at')->where('read_at', '<', now()->subDays(90))->delete();
    }
}
