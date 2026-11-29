@extends('layouts.app')
@section('title', __('messages.nav.reports'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2"><h1 class="page-title">{{ __('messages.nav.reports') }}</h1>
    <a class="btn btn-outline-primary" href="{{ route('admin.reports.export', ['from' => $from->toDateString(), 'to' => $to->toDateString()]) }}"><i class="bi bi-download me-1"></i>{{ __('messages.reports.export_csv') }}</a></div>
<form method="GET" class="card card-body mb-3"><div class="row g-2 align-items-end">
    <div class="col-6 col-md-3"><label class="form-label">{{ __('messages.common.from') }}</label><input type="date" name="from" value="{{ $from->toDateString() }}" class="form-control"></div>
    <div class="col-6 col-md-3"><label class="form-label">{{ __('messages.common.to') }}</label><input type="date" name="to" value="{{ $to->toDateString() }}" class="form-control"></div>
    <div class="col-md-3"><button class="btn btn-navy">{{ __('messages.reports.apply') }}</button></div></div></form>

<div class="row g-3 mb-3">
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="icon"><i class="bi bi-ticket-detailed"></i></div><div><div class="num">{{ $r['total'] }}</div><div class="lbl">{{ __('messages.dashboard.total') }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="icon"><i class="bi bi-stopwatch"></i></div><div><div class="num">{{ $r['avg_resolution_hours'] ?? '—' }}</div><div class="lbl">{{ __('messages.reports.avg_resolution') }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="icon"><i class="bi bi-person-exclamation"></i></div><div><div class="num">{{ $r['unassigned'] }}</div><div class="lbl">{{ __('messages.dashboard.unassigned') }}</div></div></div></div>
    <div class="col-6 col-md-3"><div class="card stat-card"><div class="icon"><i class="bi bi-arrow-counterclockwise"></i></div><div><div class="num">{{ $r['reopened'] }}</div><div class="lbl">{{ __('messages.reports.reopened') }}</div></div></div></div>
</div>

<div class="row g-3">
    @foreach ([[__('messages.reports.by_status'), $r['by_status'], fn ($k) => \App\Enums\TicketStatus::tryFrom($k)?->label() ?? $k], [__('messages.reports.by_priority'), $r['by_priority'], fn ($k) => \App\Enums\TicketPriority::tryFrom($k)?->label() ?? $k], [__('messages.reports.by_category'), $r['by_category'], fn ($k) => $k]] as [$title, $data, $label])
        @php $max = max(1, max($data ?: [0])); @endphp
        <div class="col-lg-4"><div class="card h-100"><div class="card-header">{{ $title }}</div><div class="card-body">
            @forelse ($data as $k => $v)
                <div class="mb-3"><div class="d-flex justify-content-between small"><span>{{ $label($k) }}</span><strong>{{ $v }}</strong></div><div class="bar"><span style="width:{{ round($v / $max * 100) }}%"></span></div></div>
            @empty<div class="text-muted-2 small">{{ __('messages.reports.no_data') }}</div>@endforelse
        </div></div></div>
    @endforeach
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">{{ __('messages.reports.per_day') }}</div><div class="card-body">
        @php $max = max(1, max($r['per_day'] ?: [0])); @endphp
        @forelse ($r['per_day'] as $day => $v)
            <div class="d-flex align-items-center gap-2 mb-1 small"><span style="width:90px">{{ $day }}</span><div class="bar flex-grow-1"><span style="width:{{ round($v / $max * 100) }}%"></span></div><strong style="width:28px;text-align:right">{{ $v }}</strong></div>
        @empty<div class="text-muted-2 small">{{ __('messages.reports.no_data') }}</div>@endforelse
    </div></div></div>
    <div class="col-lg-6"><div class="card h-100"><div class="card-header">{{ __('messages.reports.technician_performance') }}</div>
        <table class="table mb-0 align-middle"><thead><tr><th>{{ __('messages.tickets.technician') }}</th><th>{{ __('messages.reports.active') }}</th><th>{{ __('messages.reports.resolved') }}</th></tr></thead>
        <tbody>@forelse ($r['workload'] as $w)<tr><td>{{ $w->name }} @unless($w->is_active)<span class="hd-badge badge-status-closed">{{ __('messages.users.inactive') }}</span>@endunless</td><td>{{ $w->active_count }}</td><td>{{ $w->resolved_count }}</td></tr>
        @empty<tr><td colspan="3" class="text-muted-2 small">{{ __('messages.reports.no_data') }}</td></tr>@endforelse</tbody></table></div></div>
</div>
@endsection
