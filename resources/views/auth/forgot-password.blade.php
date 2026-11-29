@extends('layouts.guest')
@section('title', __('messages.auth.forgot_password'))
@section('content')
<h1 class="h4 fw-bold text-navy">{{ __('messages.auth.forgot_password') }}</h1>
<p class="text-muted-2 mb-4">{{ __('messages.auth.forgot_subtitle') }}</p>
<form method="POST" action="{{ route('password.email') }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="email">{{ __('validation.attributes.email') }}</label>
        <input id="email" type="email" name="email" value="{{ old('email') }}" class="form-control @error('email') is-invalid @enderror" required autofocus>
        <x-field-error name="email" />
    </div>
    <button class="btn btn-primary w-100" type="submit">{{ __('messages.auth.send_reset_link') }}</button>
</form>
<p class="text-center mt-4 mb-0 small"><a href="{{ route('login') }}">{{ __('messages.auth.back_to_login') }}</a></p>
@endsection
