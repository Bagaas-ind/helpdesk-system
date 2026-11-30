<?php

namespace App\Services;

use App\Enums\TicketStatus;
use App\Enums\UserRole;
use App\Models\Ticket;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;

class ReportService
{
    public function summary(CarbonInterface $from, CarbonInterface $to, int $tenantId): array
    {
        $base = fn () => Ticket::query()
            ->where('tickets.tenant_id', $tenantId)
            ->whereBetween('tickets.created_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]);

        $byStatus = $base()->select('status', DB::raw('count(*) as c'))->groupBy('status')->pluck('c', 'status')->all();
        $byPriority = $base()->select('priority', DB::raw('count(*) as c'))->groupBy('priority')->pluck('c', 'priority')->all();
        $byCategory = $base()->join('ticket_categories', 'ticket_categories.id', '=', 'tickets.category_id')
            ->select('ticket_categories.name', DB::raw('count(*) as c'))->groupBy('ticket_categories.name')->orderByDesc('c')->pluck('c', 'ticket_categories.name')->all();
        $perDay = $base()->select(DB::raw('date(tickets.created_at) as d'), DB::raw('count(*) as c'))->groupBy('d')->orderBy('d')->pluck('c', 'd')->all();

        $workload = User::query()->where('tenant_id', $tenantId)->where('role', UserRole::TECHNICIAN->value)
            ->withCount([
                'assignedTickets as active_count' => fn ($q) => $q->where('tenant_id', $tenantId)->whereIn('status', array_map(fn ($s) => $s->value, TicketStatus::active())),
                'assignedTickets as resolved_count' => fn ($q) => $q->where('tenant_id', $tenantId)->whereIn('status', ['resolved', 'closed'])->whereBetween('resolved_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]),
            ])->orderBy('name')->get(['id', 'name', 'is_active']);

        $resolved = $base()->whereNotNull('resolved_at')->get(['created_at', 'resolved_at']);
        $avgHours = $resolved->count() ? round($resolved->avg(fn ($t) => $t->created_at->diffInMinutes($t->resolved_at, true)) / 60, 1) : null;

        return [
            'total' => array_sum($byStatus),
            'by_status' => $byStatus,
            'by_priority' => $byPriority,
            'by_category' => $byCategory,
            'per_day' => $perDay,
            'workload' => $workload,
            'avg_resolution_hours' => $avgHours,
            'unassigned' => $base()->whereNull('assigned_to_id')->whereIn('status', ['open', 'reopened'])->count(),
            'reopened' => $base()->where('reopen_count', '>', 0)->count(),
        ];
    }

    /** CSV cell hardening against spreadsheet formula injection (=, +, -, @, tab, CR). */
    public static function csvSafe(mixed $value): string
    {
        $value = (string) $value;
        if ($value !== '' && in_array($value[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
            return "'".$value;
        }

        return $value;
    }
}
