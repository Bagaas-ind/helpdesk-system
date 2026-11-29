@extends('layouts.app')
@section('title', __('messages.common.edit'))
@section('content')
<a href="{{ route('admin.users.index') }}" class="small text-decoration-none"><i class="bi bi-arrow-left"></i> {{ __('messages.common.back') }}</a>
<h1 class="page-title mb-3 mt-1">{{ $target->name }}</h1>
<div class="card" style="max-width:640px"><div class="card-body">
<form method="POST" action="{{ route('admin.users.update', $target) }}">@csrf @method('PUT')
    <div class="mb-3"><label class="form-label" for="name">{{ __('validation.attributes.name') }}</label><input id="name" name="name" value="{{ old('name', $target->name) }}" class="form-control @error('name') is-invalid @enderror" required><x-field-error name="name" /></div>
    <div class="mb-3"><label class="form-label">{{ __('validation.attributes.email') }}</label><input class="form-control" value="{{ $target->email }}" disabled></div>
    <div class="mb-3"><label class="form-label" for="role">{{ __('messages.profile.role') }}</label>
        <select id="role" name="role" class="form-select @error('role') is-invalid @enderror">@foreach (\App\Enums\UserRole::cases() as $r)<option value="{{ $r->value }}" @selected(old('role', $target->role->value) === $r->value)>{{ $r->label() }}</option>@endforeach</select><x-field-error name="role" /></div>
    <div class="mb-3"><label class="form-label" for="is_active">{{ __('messages.users.state') }}</label>
        <select id="is_active" name="is_active" class="form-select"><option value="1" @selected(old('is_active', (int) $target->is_active) == 1)>{{ __('messages.users.active') }}</option><option value="0" @selected(old('is_active', (int) $target->is_active) == 0)>{{ __('messages.users.inactive') }}</option></select>
        <div class="form-text">{{ __('messages.users.deactivate_hint') }}</div></div>
    <div class="text-muted-2 small mb-3">{{ __('messages.users.tickets') }}: {{ $target->reported_tickets_count }} / {{ $target->assigned_tickets_count }} · {{ __('messages.users.last_login') }}: {{ $target->last_login_at?->format('d M Y H:i') ?? '—' }}</div>
    <button class="btn btn-primary">{{ __('messages.common.save') }}</button>
</form></div></div>
@endsection
