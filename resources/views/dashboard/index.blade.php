@extends('layouts.app')
@section('title', __('messages.nav.dashboard'))
@section('content')
@php $u = auth()->user(); @endphp
<div class="d-flex justify-content-between align-items-center mb-4 flex-wrap gap-2">
    <div>
        <h1 class="page-title">{{ __('messages.dashboard.welcome', ['name' => $u->name]) }}</h1>
        <div class="text-muted-2">{{ __('messages.dashboard.subtitle_'.$u->role->value) }}</div>
    </div>
    @can('create', \App\Models\Ticket::class)
        <a href="{{ route('tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('messages.nav.new_ticket') }}</a>
    @endcan
</div>

<div class="row g-3 mb-4">
    @php
        $cards = [
            ['total', 'bi-ticket-detailed', __('messages.dashboard.total'), ''],
            ['open', 'bi-inbox', __('messages.dashboard.open'), 'is-info'],
            ['in_progress', 'bi-gear-wide-connected', __('messages.statuses.in_progress'), 'is-warning'],
            ['resolved', 'bi-check2-circle', __('messages.statuses.resolved'), 'is-success'],
            ['closed', 'bi-archive', __('messages.statuses.closed'), 'is-neutral'],
        ];
        if ($u->isAdmin()) { $cards[] = ['unassigned', 'bi-person-exclamation', __('messages.dashboard.unassigned'), 'is-danger']; }
        if ($u->isTechnician()) { $cards[] = ['resolved_by_me', 'bi-trophy', __('messages.dashboard.resolved_by_me'), 'is-success']; }
    @endphp
    @foreach ($cards as [$key, $icon, $label, $tone])
        <div class="col-6 col-md-4 col-xl"><div class="card stat-card {{ $tone }}"><div class="icon"><i class="bi {{ $icon }}"></i></div><div><div class="num">{{ $stats[$key] ?? 0 }}</div><div class="lbl">{{ $label }}</div></div></div></div>
    @endforeach
</div>

<div class="row g-3">
    <div class="col-lg-8">
        @if ($u->isEmployee() && $awaiting->isNotEmpty())
            <div class="card mb-3 border-success">
                <div class="card-header text-success"><i class="bi bi-hourglass-split me-1"></i>{{ __('messages.dashboard.awaiting_confirmation') }}</div>
                <div class="list-group list-group-flush">
                    @foreach ($awaiting as $t)
                        <a class="list-group-item list-group-item-action d-flex justify-content-between" href="{{ route('tickets.show', $t) }}"><span><strong>{{ $t->reference }}</strong> · {{ $t->subject }}</span><x-status-badge :status="$t->status" /></a>
                    @endforeach
                </div>
            </div>
        @endif
        @if ($u->isTechnician())
            <div class="card mb-3">
                <div class="card-header">{{ __('messages.dashboard.my_queue') }}</div>
                @include('partials.ticket-rows', ['rows' => $queue])
            </div>
        @endif
        @if ($u->isAdmin())
            <div class="card mb-3">
                <div class="card-header d-flex justify-content-between"><span>{{ __('messages.dashboard.needs_assignment') }}</span><a href="{{ route('tickets.index', ['technician_id' => 'none']) }}" class="small">{{ __('messages.notifications.view_all') }}</a></div>
                @include('partials.ticket-rows', ['rows' => $unassigned])
            </div>
        @endif
        <div class="card">
            <div class="card-header d-flex justify-content-between"><span>{{ __('messages.dashboard.recent') }}</span><a href="{{ route('tickets.index') }}" class="small">{{ __('messages.notifications.view_all') }}</a></div>
            @include('partials.ticket-rows', ['rows' => $recent])
        </div>
    </div>
    <div class="col-lg-4">
        @if ($u->isAdmin())
            <div class="card mb-3">
                <div class="card-header">{{ __('messages.dashboard.workload') }}</div>
                <ul class="list-group list-group-flush">
                    @forelse ($technicians as $tech)
                        <li class="list-group-item d-flex justify-content-between"><span>{{ $tech->name }}</span><span class="hd-badge badge-status-open">{{ $tech->active_count }}</span></li>
                    @empty
                        <li class="list-group-item text-muted-2 small">{{ __('messages.dashboard.no_technicians') }}</li>
                    @endforelse
                </ul>
            </div>
            <div class="card">
                <div class="card-header">{{ __('messages.dashboard.activity') }}</div>
                <ul class="list-group list-group-flush">
                    @foreach ($activity as $log)
                        <li class="list-group-item small"><strong>{{ $log->actor?->name ?? __('messages.common.system') }}</strong> · {{ $log->action }}<div class="text-muted-2">{{ $log->created_at->diffForHumans() }}</div></li>
                    @endforeach
                </ul>
            </div>
        @else
            <div class="card"><div class="card-header">{{ __('messages.dashboard.quick_help') }}</div>
                <div class="card-body small text-muted-2">{{ __('messages.dashboard.help_'.$u->role->value) }}</div></div>
        @endif
    </div>
</div>
@endsection
