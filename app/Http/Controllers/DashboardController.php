<?php

namespace App\Http\Controllers;

use App\Enums\TicketStatus;
use App\Models\AuditLog;
use App\Models\Ticket;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(Request $request): View
    {
        $user = $request->user();
        $scope = fn () => Ticket::query()->visibleTo($user);
        $count = fn (array|string $status) => $scope()->whereIn('status', (array) $status)->count();

        $data = [
            'stats' => [
                'total' => $scope()->count(),
                'open' => $count([TicketStatus::OPEN->value, TicketStatus::REOPENED->value]),
                'assigned' => $count(TicketStatus::ASSIGNED->value),
                'in_progress' => $count(TicketStatus::IN_PROGRESS->value),
                'resolved' => $count(TicketStatus::RESOLVED->value),
                'closed' => $count(TicketStatus::CLOSED->value),
            ],
            'recent' => $scope()->with(['reporter:id,name', 'technician:id,name', 'category:id,name'])->latest('id')->limit(8)->get(),
        ];

        if ($user->isAdmin()) {
            $data['unassigned'] = Ticket::where('tenant_id', $user->tenant_id)->whereNull('assigned_to_id')->whereIn('status', ['open', 'reopened'])->with('reporter:id,name')->latest('id')->limit(6)->get();
            $data['technicians'] = User::where('tenant_id', $user->tenant_id)->technicians()->active()->withCount(['assignedTickets as active_count' => fn ($q) => $q->where('tenant_id', $user->tenant_id)->whereIn('status', ['assigned', 'in_progress', 'reopened'])])->orderBy('name')->get();
            $data['activity'] = AuditLog::whereHas('actor', fn ($q) => $q->where('tenant_id', $user->tenant_id))->with('actor:id,name')->latest('id')->limit(8)->get();
            $data['stats']['unassigned'] = Ticket::whereHas('reporter', fn ($q) => $q->where('tenant_id', $user->tenant_id))->whereNull('assigned_to_id')->whereIn('status', ['open', 'reopened'])->count();
        } elseif ($user->isTechnician()) {
            $data['stats']['resolved_by_me'] = Ticket::whereHas('reporter', fn ($q) => $q->where('tenant_id', $user->tenant_id))->where('assigned_to_id', $user->id)->whereIn('status', ['resolved', 'closed'])->count();
            $data['queue'] = $scope()->whereIn('status', ['in_progress', 'reopened'])->with('reporter:id,name')->latest('updated_at')->limit(6)->get();
        } else {
            $data['awaiting'] = $scope()->where('status', TicketStatus::RESOLVED->value)->latest('id')->limit(6)->get();
        }

        return view('dashboard.index', $data);
    }
}
