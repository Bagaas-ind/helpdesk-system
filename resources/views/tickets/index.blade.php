@extends('layouts.app')
@section('title', __('messages.nav.tickets'))
@section('content')
@php $u = auth()->user(); @endphp
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
    <h1 class="page-title">{{ $u->isEmployee() ? __('messages.nav.my_tickets') : ($u->isTechnician() ? __('messages.nav.assigned_tickets') : __('messages.nav.all_tickets')) }}</h1>
    @can('create', \App\Models\Ticket::class)<a href="{{ route('tickets.create') }}" class="btn btn-primary"><i class="bi bi-plus-lg me-1"></i>{{ __('messages.nav.new_ticket') }}</a>@endcan
</div>
<form method="GET" class="card card-body mb-3">
    <div class="row g-2">
        <div class="col-md-4"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('messages.tickets.search_placeholder') }}"></div>
        <div class="col-6 col-md-2"><select name="status" class="form-select"><option value="">{{ __('messages.tickets.all_statuses') }}</option>@foreach (\App\Enums\TicketStatus::cases() as $s)<option value="{{ $s->value }}" @selected(request('status') === $s->value)>{{ $s->label() }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><select name="priority" class="form-select"><option value="">{{ __('messages.tickets.all_priorities') }}</option>@foreach (\App\Enums\TicketPriority::cases() as $p)<option value="{{ $p->value }}" @selected(request('priority') === $p->value)>{{ $p->label() }}</option>@endforeach</select></div>
        <div class="col-6 col-md-2"><select name="category_id" class="form-select"><option value="">{{ __('messages.tickets.all_categories') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(request('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select></div>
        @if ($u->isAdmin())
            <div class="col-6 col-md-2"><select name="technician_id" class="form-select"><option value="">{{ __('messages.tickets.all_technicians') }}</option><option value="none" @selected(request('technician_id') === 'none')>{{ __('messages.tickets.unassigned') }}</option>@foreach ($technicians as $t)<option value="{{ $t->id }}" @selected(request('technician_id') == $t->id)>{{ $t->name }}</option>@endforeach</select></div>
        @endif
        <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control" title="{{ __('messages.common.from') }}"></div>
        <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control" title="{{ __('messages.common.to') }}"></div>
        <div class="col-6 col-md-2"><select name="sort" class="form-select">@foreach (['newest', 'oldest', 'priority', 'updated'] as $s)<option value="{{ $s }}" @selected(request('sort', 'newest') === $s)>{{ __('messages.tickets.sort_'.$s) }}</option>@endforeach</select></div>
        <div class="col-6 col-md-4 d-flex gap-2"><button class="btn btn-navy"><i class="bi bi-search me-1"></i>{{ __('messages.common.filter') }}</button><a href="{{ route('tickets.index') }}" class="btn btn-outline-secondary">{{ __('messages.common.reset') }}</a></div>
    </div>
</form>
<div class="card">
    @if ($tickets->isEmpty())
        <div class="empty-state"><i class="bi bi-inbox"></i><div class="mt-2">{{ __('messages.tickets.empty') }}</div></div>
    @else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('messages.tickets.reference') }}</th><th>{{ __('messages.tickets.subject') }}</th><th>{{ __('messages.tickets.category') }}</th><th>{{ __('messages.tickets.status') }}</th><th>{{ __('messages.tickets.priority') }}</th>@unless($u->isEmployee())<th>{{ __('messages.tickets.reporter') }}</th>@endunless<th>{{ __('messages.tickets.technician') }}</th><th>{{ __('messages.tickets.created') }}</th></tr></thead>
            <tbody>
            @foreach ($tickets as $t)
                <tr>
                    <td><a class="fw-semibold text-decoration-none" href="{{ route('tickets.show', $t) }}">{{ $t->reference }}</a></td>
                    <td style="max-width:280px" class="text-truncate">{{ $t->subject }}</td>
                    <td>{{ $t->category?->name }}</td>
                    <td><x-status-badge :status="$t->status" /></td>
                    <td><x-priority-badge :priority="$t->priority" /></td>
                    @unless($u->isEmployee())<td>{{ $t->reporter?->name }}</td>@endunless
                    <td>{{ $t->technician?->name ?? '—' }}</td>
                    <td class="text-muted-2 small">{{ $t->created_at->format('d M Y') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
    <div class="card-footer bg-white d-flex justify-content-between align-items-center flex-wrap gap-2"><small class="text-muted-2">{{ __('messages.common.showing', ['from' => $tickets->firstItem(), 'to' => $tickets->lastItem(), 'total' => $tickets->total()]) }}</small>{{ $tickets->links() }}</div>
    @endif
</div>
@endsection
