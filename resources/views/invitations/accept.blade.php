@extends('layouts.guest')
@section('title', __('messages.invitations.accept_title'))
@section('content')
<h1 class="h4 fw-bold text-navy">{{ __('messages.invitations.accept_title') }}</h1>
<p class="text-muted-2 mb-4">{{ __('messages.invitations.accept_subtitle', ['email' => $invitation->email, 'role' => __('messages.roles.'.$invitation->role)]) }}</p>
<form method="POST" action="{{ route('invitations.accept', $token) }}" novalidate>
    @csrf
    <div class="mb-3">
        <label class="form-label" for="name">{{ __('validation.attributes.name') }}</label>
        <input id="name" name="name" value="{{ old('name', $invitation->name) }}" class="form-control @error('name') is-invalid @enderror" required autofocus>
        <x-field-error name="name" />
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
    <button class="btn btn-primary w-100" type="submit">{{ __('messages.invitations.accept_button') }}</button>
</form>
@endsection
