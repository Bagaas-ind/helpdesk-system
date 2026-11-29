@extends('layouts.app')
@section('title', __('messages.nav.invitations'))
@section('content')
<h1 class="page-title mb-3">{{ __('messages.nav.invitations') }}</h1>
<div class="card mb-3"><div class="card-header">{{ __('messages.invitations.invite_technician') }}</div><div class="card-body">
<form method="POST" action="{{ route('admin.invitations.store') }}" class="row g-2">@csrf
    <div class="col-md-3"><input name="name" value="{{ old('name') }}" class="form-control" placeholder="{{ __('validation.attributes.name') }} ({{ __('messages.common.optional') }})"></div>
    <div class="col-md-3"><select name="role" class="form-select" required><option value="employee">{{ __('messages.roles.employee') }}</option><option value="technician">{{ __('messages.roles.technician') }}</option></select></div>
    <div class="col-md-3"><input type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" placeholder="{{ __('validation.attributes.email') }}" required><x-field-error name="email" /></div>
    <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-send me-1"></i>{{ __('messages.invitations.send') }}</button></div>
</form>
@error('invitation')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
<div class="form-text mt-2">{{ __('messages.invitations.hint', ['hours' => config('helpdesk.invitation_ttl_hours')]) }}</div></div></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>{{ __('validation.attributes.email') }}</th><th>{{ __('messages.nav.users') }}</th><th>{{ __('messages.invitations.invited_by') }}</th><th>{{ __('messages.invitations.expires') }}</th><th>{{ __('messages.users.state') }}</th><th></th></tr></thead>
    <tbody>@forelse ($invitations as $i)
        @php $st = $i->status(); @endphp
        <tr><td>{{ $i->email }}</td><td>{{ __('messages.roles.'.$i->role) }}</td><td>{{ $i->inviter?->name }}</td><td class="small">{{ $i->expires_at->format('d M Y H:i') }}</td>
        <td><span class="hd-badge {{ $st === 'pending' ? 'badge-status-open' : ($st === 'accepted' ? 'badge-status-resolved' : 'badge-status-closed') }}">{{ __('messages.invitations.status.'.$st) }}</span></td>
        <td class="text-end text-nowrap">@if ($st !== 'accepted')
            <form class="d-inline" method="POST" action="{{ route('admin.invitations.resend', $i) }}">@csrf<button class="btn btn-sm btn-outline-primary">{{ __('messages.invitations.resend') }}</button></form>
            @if ($st === 'pending')<form class="d-inline" method="POST" action="{{ route('admin.invitations.destroy', $i) }}" data-confirm="{{ __('messages.common.confirm') }}">@csrf @method('DELETE')<button class="btn btn-sm btn-outline-danger">{{ __('messages.invitations.revoke') }}</button></form>@endif @endif</td></tr>
    @empty<tr><td colspan="6"><div class="empty-state">{{ __('messages.invitations.empty') }}</div></td></tr>@endforelse</tbody></table></div>
    @if ($invitations->hasPages())<div class="card-footer bg-white">{{ $invitations->links() }}</div>@endif</div>
@endsection
