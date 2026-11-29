@extends('layouts.guest')
@section('title', __('messages.auth.reset_password'))
@section('content')
<h1 class="h4 fw-bold text-navy mb-4">{{ __('messages.auth.reset_password') }}</h1>
<form method="POST" action="{{ route('password.update') }}" novalidate>
    @csrf
    <input type="hidden" name="token" value="{{ $token }}">
    <div class="mb-3">
        <label class="form-label" for="email">{{ __('validation.attributes.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email', $email) }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="username">
        <x-field-error name="email" />
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">{{ __('messages.profile.new_password') }}</label>
        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
        <div class="form-text">{{ __('messages.auth.password_hint') }}</div>
        <x-field-error name="password" />
    </div>
    <div class="mb-3">
        <label class="form-label" for="password_confirmation">{{ __('validation.attributes.password_confirmation') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100" type="submit">{{ __('messages.auth.reset_password') }}</button>
</form>
@endsection
