<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

/**
 * Generates HD-YYYY-NNNNNN references from a per-year counter row that is locked while incremented,
 * so concurrent requests can never obtain the same number. The tickets.reference UNIQUE index is the backstop.
 */
class TicketReferenceGenerator
{
    public function next(): string
    {
        $year = (int) now()->format('Y');

        return DB::transaction(function () use ($year) {
            DB::table('ticket_sequences')->insertOrIgnore(['year' => $year, 'last_number' => 0]);
            $row = DB::table('ticket_sequences')->where('year', $year)->lockForUpdate()->first();
            $next = $row->last_number + 1;
            DB::table('ticket_sequences')->where('year', $year)->update(['last_number' => $next]);

            return sprintf('HD-%d-%06d', $year, $next);
        });
    }
}
