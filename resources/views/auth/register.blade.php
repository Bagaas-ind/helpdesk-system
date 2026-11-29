@extends('layouts.guest')
@section('title', __('messages.auth.register'))
@section('content')
<h1 class="h4 fw-bold text-navy">{{ __('messages.auth.register') }}</h1>
<p class="text-muted-2 mb-4">{{ __('messages.auth.register_subtitle') }}</p>
<form method="POST" action="{{ route('register') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="name">{{ __('validation.attributes.name') }}</label>
        <input id="name" name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" required autofocus autocomplete="name">
        <x-field-error name="name" />
    </div>
    <div class="mb-3">
        <label class="form-label" for="email">{{ __('validation.attributes.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autocomplete="username">
        <x-field-error name="email" />
    </div>
    <div class="mb-3">
        <label class="form-label" for="password">{{ __('validation.attributes.password') }}</label>
        <input id="password" type="password" name="password" class="form-control @error('password') is-invalid @enderror" required autocomplete="new-password">
        <div class="form-text">{{ __('messages.auth.password_hint') }}</div>
        <x-field-error name="password" />
    </div>
    <div class="mb-3">
        <label class="form-label" for="password_confirmation">{{ __('validation.attributes.password_confirmation') }}</label>
        <input id="password_confirmation" type="password" name="password_confirmation" class="form-control" required autocomplete="new-password">
    </div>
    <button class="btn btn-primary w-100" type="submit">{{ __('messages.auth.create_account') }}</button>
</form>
@if (config('services.google.client_id'))
    <div class="text-center text-muted-2 my-3 small">{{ __('messages.auth.or') }}</div>
    <a href="{{ route('google.redirect') }}" class="btn btn-outline-secondary w-100"><i class="bi bi-google me-2"></i>{{ __('messages.auth.google_sign_in') }}</a>
@endif
<p class="text-center mt-4 mb-0 small">{{ __('messages.auth.have_account') }} <a href="{{ route('login') }}">{{ __('messages.auth.sign_in') }}</a></p>
@endsection
