@extends('layouts.app')
@section('title', __('messages.nav.profile'))
@section('content')
<h1 class="page-title mb-3">{{ __('messages.nav.profile') }}</h1>
<div class="row g-3">
<div class="col-lg-6"><div class="card"><div class="card-header">{{ __('messages.profile.info') }}</div><div class="card-body">
    <form method="POST" action="{{ route('profile.update') }}">@csrf @method('PUT')
        <div class="mb-3"><label class="form-label" for="name">{{ __('validation.attributes.name') }}</label><input id="name" name="name" value="{{ old('name', $user->name) }}" class="form-control @error('name') is-invalid @enderror" required><x-field-error name="name" /></div>
        <div class="mb-3"><label class="form-label">{{ __('validation.attributes.email') }}</label><input class="form-control" value="{{ $user->email }}" disabled><div class="form-text">{{ __('messages.profile.email_readonly') }}</div></div>
        <div class="mb-3"><label class="form-label">{{ __('messages.profile.role') }}</label><input class="form-control" value="{{ $user->role->label() }}" disabled></div>
        <div class="mb-3"><label class="form-label" for="locale">{{ __('messages.nav.language') }}</label><select id="locale" name="locale" class="form-select"><option value="id" @selected($user->locale === 'id')>Bahasa Indonesia</option><option value="en" @selected($user->locale === 'en')>English</option></select></div>
        <button class="btn btn-primary">{{ __('messages.common.save') }}</button>
    </form></div></div></div>
<div class="col-lg-6"><div class="card"><div class="card-header">{{ __('messages.profile.change_password') }}</div><div class="card-body">
    <form method="POST" action="{{ route('profile.password') }}">@csrf @method('PUT')
        <div class="mb-3"><label class="form-label" for="current_password">{{ __('validation.attributes.current_password') }}</label><input id="current_password" type="password" name="current_password" class="form-control @error('current_password') is-invalid @enderror" required autocomplete="current-password"><x-field-error name="current_password" /></div>
        <div class="mb-3"><label class="form-label" for="password">{{ __('messages.profile.new_password') }}</label><input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password"><div class="form-text">{{ __('messages.auth.password_hint') }}</div><x-field-error name="password" /></div>
        <div class="mb-3"><label class="form-label" for="password_confirmation">{{ __('validation.attributes.password_confirmation') }}</label><input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password"></div>
        <button class="btn btn-navy">{{ __('messages.profile.change_password') }}</button>
    </form></div></div></div>
</div>
@endsection
