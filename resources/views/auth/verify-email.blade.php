@extends('layouts.guest')
@section('title', __('messages.otp.title'))
@section('content')
<h1 class="h4 fw-bold text-navy">{{ __('messages.otp.title') }}</h1>
<p class="text-muted-2">{{ __('messages.otp.subtitle', ['email' => auth()->user()->email]) }}</p>
<form method="POST" action="{{ route('verification.verify') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="code">{{ __('messages.otp.code') }}</label>
        <input id="code" name="code" inputmode="numeric" autocomplete="one-time-code" maxlength="6" class="form-control otp-input @error('code') is-invalid @enderror" required autofocus>
        <x-field-error name="code" />
    </div>
    <button class="btn btn-primary w-100" type="submit">{{ __('messages.otp.verify') }}</button>
</form>
<form method="POST" action="{{ route('verification.resend') }}" class="mt-3 text-center">
    @csrf
    <button class="btn btn-link btn-sm">{{ __('messages.otp.resend') }}</button>
</form>
<form method="POST" action="{{ route('logout') }}" class="text-center">
    @csrf
    <button class="btn btn-link btn-sm text-muted-2">{{ __('messages.nav.logout') }}</button>
</form>
@endsection
