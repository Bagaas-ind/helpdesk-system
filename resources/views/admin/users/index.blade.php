@extends('layouts.app')
@section('title', __('messages.nav.users'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2"><h1 class="page-title">{{ __('messages.nav.users') }}</h1>
    <a href="{{ route('admin.invitations.index') }}" class="btn btn-primary"><i class="bi bi-envelope-plus me-1"></i>{{ __('messages.invitations.invite_technician') }}</a></div>
<form method="GET" class="card card-body mb-3"><div class="row g-2">
    <div class="col-md-5"><input type="search" name="q" value="{{ request('q') }}" class="form-control" placeholder="{{ __('messages.users.search_placeholder') }}"></div>
    <div class="col-6 col-md-3"><select name="role" class="form-select"><option value="">{{ __('messages.users.all_roles') }}</option>@foreach (\App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected(request('role') === $r->value)>{{ $r->label() }}</option>@endforeach</select></div>
    <div class="col-6 col-md-2"><select name="active" class="form-select"><option value="">{{ __('messages.users.all_states') }}</option><option value="1" @selected(request('active') === '1')>{{ __('messages.users.active') }}</option><option value="0" @selected(request('active') === '0')>{{ __('messages.users.inactive') }}</option></select></div>
    <div class="col-md-2 d-flex gap-2"><button class="btn btn-navy">{{ __('messages.common.filter') }}</button><a class="btn btn-outline-secondary" href="{{ route('admin.users.index') }}">{{ __('messages.common.reset') }}</a></div>
</div></form>
<div class="card"><div class="table-responsive"><table class="table table-hover align-middle mb-0">
    <thead><tr><th>{{ __('validation.attributes.name') }}</th><th>{{ __('validation.attributes.email') }}</th><th>{{ __('messages.profile.role') }}</th><th>{{ __('messages.users.state') }}</th><th>{{ __('messages.users.tickets') }}</th><th></th></tr></thead>
    <tbody>@foreach ($users as $user)
        <tr><td class="fw-semibold">{{ $user->name }}</td><td>{{ $user->email }} @unless($user->hasVerifiedEmail())<span class="hd-badge badge-status-in-progress">{{ __('messages.users.unverified') }}</span>@endunless</td>
        <td>{{ $user->role->label() }}</td>
        <td><span class="hd-badge {{ $user->is_active ? 'badge-status-resolved' : 'badge-status-closed' }}">{{ $user->is_active ? __('messages.users.active') : __('messages.users.inactive') }}</span></td>
        <td>{{ $user->isTechnician() ? $user->assigned_tickets_count : $user->reported_tickets_count }}</td>
        <td class="text-end"><a href="{{ route('admin.users.edit', $user) }}" class="btn btn-sm btn-outline-primary">{{ __('messages.common.edit') }}</a></td></tr>
    @endforeach</tbody></table></div>
    <div class="card-footer bg-white">{{ $users->links() }}</div></div>
@endsection
