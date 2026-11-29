@extends('layouts.app')
@section('title', __('messages.nav.settings'))
@section('content')
<h1 class="page-title mb-3">{{ __('messages.nav.settings') }}</h1>
<div class="card" style="max-width:720px"><div class="card-body">
<form method="POST" action="{{ route('admin.settings.update') }}">@csrf @method('PUT')
    <div class="mb-3"><label class="form-label" for="org_name">{{ __('messages.settings.org_name') }}</label><input id="org_name" name="org_name" value="{{ old('org_name', $s['org_name']) }}" class="form-control @error('org_name') is-invalid @enderror" required><x-field-error name="org_name" /></div>
    <div class="mb-3"><label class="form-label" for="support_email">{{ __('messages.settings.support_email') }}</label><input id="support_email" type="email" name="support_email" value="{{ old('support_email', $s['support_email']) }}" class="form-control @error('support_email') is-invalid @enderror"><x-field-error name="support_email" /></div>
    <div class="mb-3"><label class="form-label" for="default_locale">{{ __('messages.settings.default_locale') }}</label><select id="default_locale" name="default_locale" class="form-select"><option value="id" @selected(old('default_locale', $s['default_locale']) === 'id')>Bahasa Indonesia</option><option value="en" @selected(old('default_locale', $s['default_locale']) === 'en')>English</option></select></div>
    <div class="form-check form-switch mb-3"><input type="hidden" name="allow_registration" value="0"><input class="form-check-input" type="checkbox" id="allow_registration" name="allow_registration" value="1" @checked(old('allow_registration', $s['allow_registration']) == 1)><label class="form-check-label" for="allow_registration">{{ __('messages.settings.allow_registration') }}</label></div>
    <div class="mb-3"><label class="form-label" for="allowed_email_domain">{{ __('messages.settings.allowed_domain') }}</label><input id="allowed_email_domain" name="allowed_email_domain" value="{{ old('allowed_email_domain', $s['allowed_email_domain']) }}" class="form-control @error('allowed_email_domain') is-invalid @enderror" placeholder="company.co.id"><div class="form-text">{{ __('messages.settings.allowed_domain_hint') }}</div><x-field-error name="allowed_email_domain" /></div>
    <button class="btn btn-primary">{{ __('messages.common.save') }}</button>
</form></div></div>
@endsection
