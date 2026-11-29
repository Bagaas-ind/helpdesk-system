@extends('layouts.app')
@section('title', $ticket->reference)
@section('content')
@php $u = auth()->user(); @endphp
<div class="d-flex justify-content-between align-items-start mb-3 flex-wrap gap-2">
    <div>
        <a href="{{ route('tickets.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> {{ __('messages.common.back') }}</a>
        <h1 class="page-title mt-1">{{ $ticket->reference }} <span class="fw-normal text-muted-2">·</span> {{ $ticket->subject }}</h1>
    </div>
    <div class="d-flex gap-2 align-items-center"><x-status-badge :status="$ticket->status" /><x-priority-badge :priority="$ticket->priority" /></div>
</div>

@foreach (['status', 'technician_id', 'resolution_notes', 'reason', 'note', 'body', 'attachments'] as $field)
    @error($field)<div class="alert alert-danger">{{ $message }}</div>@enderror
@endforeach

<div class="row g-3">
<div class="col-lg-8">
    <div class="card mb-3"><div class="card-header">{{ __('messages.tickets.description') }}</div>
        <div class="card-body" style="white-space:pre-wrap;word-break:break-word">{{ $ticket->description }}</div></div>

    @if ($ticket->resolution_notes && in_array($ticket->status, [\App\Enums\TicketStatus::RESOLVED, \App\Enums\TicketStatus::CLOSED]))
        <div class="card mb-3 border-success"><div class="card-header text-success"><i class="bi bi-check-circle me-1"></i>{{ __('messages.tickets.resolution_notes') }}</div>
            <div class="card-body" style="white-space:pre-wrap;word-break:break-word">{{ $ticket->resolution_notes }}</div></div>
    @endif

    {{-- Actions --}}
    @can('confirm', $ticket)
        <div class="card mb-3 border-success"><div class="card-body d-flex justify-content-between align-items-center flex-wrap gap-2">
            <div><strong>{{ __('messages.tickets.confirm_title') }}</strong><div class="text-muted-2 small">{{ __('messages.tickets.confirm_text') }}</div></div>
            <form method="POST" action="{{ route('tickets.close', $ticket) }}" class="d-flex gap-2">@csrf
                @if ($u->isAdmin())<input name="note" class="form-control" placeholder="{{ __('messages.tickets.admin_close_note') }}" required>@endif
                <button class="btn btn-success text-nowrap"><i class="bi bi-check2-all me-1"></i>{{ __('messages.tickets.confirm_close') }}</button></form>
        </div></div>
    @endcan
    @can('startWork', $ticket)
        <form method="POST" action="{{ route('tickets.start', $ticket) }}" class="mb-3">@csrf<button class="btn btn-primary"><i class="bi bi-play-fill me-1"></i>{{ __('messages.tickets.start_work') }}</button></form>
    @endcan
    @can('resolve', $ticket)
        <div class="card mb-3"><div class="card-header">{{ __('messages.tickets.resolve_title') }}</div><div class="card-body">
            <form method="POST" action="{{ route('tickets.resolve', $ticket) }}">@csrf
                <textarea name="resolution_notes" rows="4" class="form-control mb-2 @error('resolution_notes') is-invalid @enderror" placeholder="{{ __('messages.tickets.resolution_placeholder') }}" required>{{ old('resolution_notes') }}</textarea>
                <button class="btn btn-success"><i class="bi bi-check2-circle me-1"></i>{{ __('messages.tickets.mark_resolved') }}</button>
            </form></div></div>
    @endcan
    @can('reopen', $ticket)
        <div class="card mb-3"><div class="card-header">{{ __('messages.tickets.reopen_title') }}</div><div class="card-body">
            <form method="POST" action="{{ route('tickets.reopen', $ticket) }}">@csrf
                <textarea name="reason" rows="3" class="form-control mb-2" placeholder="{{ __('messages.tickets.reopen_placeholder') }}" required>{{ old('reason') }}</textarea>
                <button class="btn btn-outline-danger"><i class="bi bi-arrow-counterclockwise me-1"></i>{{ __('messages.tickets.request_reopen') }}</button>
            </form></div></div>
    @endcan

    {{-- Conversation --}}
    <div class="card mb-3"><div class="card-header">{{ __('messages.tickets.conversation') }} ({{ $comments->count() }})</div><div class="card-body">
        @forelse ($comments as $c)
            <div class="comment {{ $c->is_internal_note ? 'internal' : '' }}">
                <div class="d-flex justify-content-between"><span class="who">{{ $c->author->name }} <small class="text-muted-2 fw-normal">· {{ $c->author->role->label() }}</small>@if ($c->is_internal_note) <span class="hd-badge badge-priority-high ms-1"><i class="bi bi-lock-fill"></i> {{ __('messages.tickets.internal_note') }}</span>@endif</span><small class="text-muted-2">{{ $c->created_at->format('d M Y H:i') }}</small></div>
                <div class="body">{{ $c->body }}</div>
                @foreach ($c->attachments as $a)
                    <a class="small d-inline-block mt-2 me-2" href="{{ route('tickets.attachments.download', [$ticket, $a]) }}"><i class="bi bi-paperclip"></i> {{ $a->original_name }} ({{ $a->humanSize() }})</a>
                @endforeach
            </div>
        @empty
            <div class="empty-state py-3"><i class="bi bi-chat-dots"></i><div class="mt-2">{{ __('messages.tickets.no_comments') }}</div></div>
        @endforelse

        @can('comment', $ticket)
            <hr>
            <form method="POST" action="{{ route('tickets.comment', $ticket) }}" enctype="multipart/form-data">@csrf
                <textarea name="body" rows="3" class="form-control mb-2 @error('body') is-invalid @enderror" placeholder="{{ __('messages.tickets.write_comment') }}" required>{{ old('body') }}</textarea>
                <div class="row g-2 align-items-center">
                    <div class="col-md"><input type="file" name="attachments[]" multiple class="form-control form-control-sm" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.log,.csv,.doc,.docx,.xls,.xlsx"></div>
                    @can('addInternalNote', $ticket)
                        <div class="col-auto"><div class="form-check"><input class="form-check-input" type="checkbox" name="is_internal" value="1" id="is_internal"><label class="form-check-label" for="is_internal"><i class="bi bi-lock"></i> {{ __('messages.tickets.internal_note') }}</label></div></div>
                    @endcan
                    <div class="col-auto"><button class="btn btn-primary"><i class="bi bi-send me-1"></i>{{ __('messages.tickets.send') }}</button></div>
                </div>
                @can('addInternalNote', $ticket)<div class="form-text">{{ __('messages.tickets.internal_hint') }}</div>@endcan
            </form>
        @else
            @if ($ticket->status === \App\Enums\TicketStatus::CLOSED)<div class="alert alert-secondary mb-0 mt-2">{{ __('messages.errors.ticket_closed') }}</div>@endif
        @endcan
    </div></div>
</div>

<div class="col-lg-4">
    <div class="card mb-3"><div class="card-header">{{ __('messages.tickets.details') }}</div>
        <ul class="list-group list-group-flush small">
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('messages.tickets.category') }}</span><span>{{ $ticket->category?->name }}</span></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('messages.tickets.reporter') }}</span><span>{{ $ticket->reporter?->name }}</span></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('messages.tickets.technician') }}</span><span>{{ $ticket->technician?->name ?? '—' }}</span></li>
            <li class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('messages.tickets.created') }}</span><span>{{ $ticket->created_at->format('d M Y H:i') }}</span></li>
            @if ($ticket->resolved_at)<li class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('messages.tickets.resolved_at') }}</span><span>{{ $ticket->resolved_at->format('d M Y H:i') }}</span></li>@endif
            @if ($ticket->reopen_count)<li class="list-group-item d-flex justify-content-between"><span class="text-muted-2">{{ __('messages.tickets.reopen_count') }}</span><span>{{ $ticket->reopen_count }}</span></li>@endif
        </ul></div>

    @if ($u->isAdmin())
        <div class="card mb-3"><div class="card-header">{{ __('messages.tickets.admin_controls') }}</div><div class="card-body">
            @can('assign', $ticket)
                <form method="POST" action="{{ route('tickets.assign', $ticket) }}" class="mb-3">@csrf
                    <label class="form-label">{{ __('messages.tickets.assign_technician') }}</label>
                    <select name="technician_id" class="form-select mb-2" required><option value="">{{ __('messages.common.choose') }}</option>@foreach ($technicians as $t)<option value="{{ $t->id }}" @selected($ticket->assigned_to_id === $t->id)>{{ $t->name }}</option>@endforeach</select>
                    <button class="btn btn-primary btn-sm w-100">{{ __('messages.tickets.assign') }}</button>
                </form>
            @endcan
            <form method="POST" action="{{ route('tickets.priority', $ticket) }}">@csrf
                <label class="form-label">{{ __('messages.tickets.priority') }}</label>
                <select name="priority" class="form-select mb-2">@foreach (\App\Enums\TicketPriority::cases() as $p)<option value="{{ $p->value }}" @selected($ticket->priority === $p)>{{ $p->label() }}</option>@endforeach</select>
                <button class="btn btn-outline-primary btn-sm w-100">{{ __('messages.tickets.update_priority') }}</button>
            </form>
        </div></div>
    @endif

    <div class="card mb-3"><div class="card-header">{{ __('messages.tickets.attachments') }} ({{ $attachments->count() }})</div>
        <ul class="list-group list-group-flush small">
            @forelse ($attachments as $a)
                <li class="list-group-item d-flex justify-content-between align-items-center"><a href="{{ route('tickets.attachments.download', [$ticket, $a]) }}" class="text-truncate me-2"><i class="bi bi-paperclip"></i> {{ $a->original_name }}</a><span class="text-muted-2">{{ $a->humanSize() }}@if ($a->is_internal) <i class="bi bi-lock-fill" title="{{ __('messages.tickets.internal_note') }}"></i>@endif</span></li>
            @empty
                <li class="list-group-item text-muted-2">{{ __('messages.tickets.no_attachments') }}</li>
            @endforelse
        </ul></div>

    <div class="card"><div class="card-header">{{ __('messages.tickets.history') }}</div><div class="card-body">
        <ul class="timeline small">
            @foreach ($ticket->statusHistories as $h)
                <li><strong>{{ $h->to_status->label() }}</strong>@if ($h->from_status) <span class="text-muted-2">← {{ $h->from_status->label() }}</span>@endif
                    <div class="text-muted-2">{{ $h->actor?->name ?? __('messages.common.system') }} · {{ $h->created_at->format('d M Y H:i') }}</div>
                    @if ($h->note)<div class="mt-1" style="white-space:pre-wrap;word-break:break-word">{{ \Illuminate\Support\Str::limit($h->note, 300) }}</div>@endif</li>
            @endforeach
        </ul></div></div>

    @if ($activities->isNotEmpty())
        <div class="card mt-3"><div class="card-header">{{ __('messages.tickets.activity_log') }}</div>
            <ul class="list-group list-group-flush small">
                @foreach ($activities as $a)<li class="list-group-item"><strong>{{ $a->action }}</strong> · {{ $a->actor?->name ?? '—' }}<div class="text-muted-2">{{ $a->created_at->format('d M Y H:i') }} · {{ $a->ip_address }}</div></li>@endforeach
            </ul></div>
    @endif
</div>
</div>
@endsection
