@extends('layouts.app')
@section('title', __('messages.nav.audit_logs'))
@section('content')
<h1 class="page-title mb-3">{{ __('messages.nav.audit_logs') }}</h1>
<form method="GET" class="card card-body mb-3"><div class="row g-2">
    <div class="col-md-3"><select name="action" class="form-select"><option value="">{{ __('messages.audit.all_actions') }}</option>@foreach ($actions as $a)<option value="{{ $a }}" @selected(request('action') === $a)>{{ $a }}</option>@endforeach</select></div>
    <div class="col-md-3"><select name="actor_id" class="form-select"><option value="">{{ __('messages.audit.all_actors') }}</option>@foreach ($staff as $s)<option value="{{ $s->id }}" @selected(request('actor_id') == $s->id)>{{ $s->name }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><input type="date" name="from" value="{{ request('from') }}" class="form-control"></div>
    <div class="col-6 col-md-2"><input type="date" name="to" value="{{ request('to') }}" class="form-control"></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy">{{ __('messages.common.filter') }}</button><a class="btn btn-outline-secondary" href="{{ route('admin.audit.index') }}">{{ __('messages.common.reset') }}</a></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>{{ __('messages.audit.time') }}</th><th>{{ __('messages.audit.actor') }}</th><th>{{ __('messages.audit.action') }}</th><th>{{ __('messages.audit.subject') }}</th><th>IP</th><th>{{ __('messages.audit.details') }}</th></tr></thead>
    <tbody>@forelse ($logs as $l)
        <tr><td class="small text-nowrap">{{ $l->created_at->format('d M Y H:i:s') }}</td><td>{{ $l->actor?->name ?? __('messages.common.system') }}</td><td><code>{{ $l->action }}</code></td>
        <td class="small">{{ $l->subject_type }}@if ($l->subject_id) #{{ $l->subject_id }}@endif</td><td class="small">{{ $l->ip_address }}</td>
        <td class="small text-muted-2" style="max-width:280px;word-break:break-all">{{ $l->metadata ? \Illuminate\Support\Str::limit(json_encode($l->metadata, JSON_UNESCAPED_UNICODE), 160) : '' }}</td></tr>
    @empty<tr><td colspan="6"><div class="empty-state">{{ __('messages.audit.empty') }}</div></td></tr>@endforelse</tbody></table></div>
    <div class="card-footer bg-white">{{ $logs->links() }}</div></div>
@endsection
