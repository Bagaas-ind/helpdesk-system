@extends('layouts.app')
@section('title', __('messages.nav.new_ticket'))
@section('content')
<h1 class="page-title mb-3">{{ __('messages.nav.new_ticket') }}</h1>
<div class="card"><div class="card-body">
<form method="POST" action="{{ route('tickets.store') }}" enctype="multipart/form-data" novalidate>
    @csrf
    <div class="row g-3">
        <div class="col-12"><label class="form-label" for="subject">{{ __('messages.tickets.subject') }}</label>
            <input id="subject" name="subject" value="{{ old('subject') }}" maxlength="160" class="form-control @error('subject') is-invalid @enderror" required><x-field-error name="subject" /></div>
        <div class="col-md-6"><label class="form-label" for="category_id">{{ __('messages.tickets.category') }}</label>
            <select id="category_id" name="category_id" class="form-select @error('category_id') is-invalid @enderror" required><option value="">{{ __('messages.common.choose') }}</option>@foreach ($categories as $c)<option value="{{ $c->id }}" @selected(old('category_id') == $c->id)>{{ $c->name }}</option>@endforeach</select><x-field-error name="category_id" /></div>
        <div class="col-md-6"><label class="form-label" for="priority">{{ __('messages.tickets.priority') }}</label>
            <select id="priority" name="priority" class="form-select @error('priority') is-invalid @enderror">@foreach (\App\Enums\TicketPriority::employeeSelectable() as $p)<option value="{{ $p->value }}" @selected(old('priority', 'medium') === $p->value)>{{ $p->label() }}</option>@endforeach</select>
            <div class="form-text">{{ __('messages.tickets.priority_hint') }}</div><x-field-error name="priority" /></div>
        <div class="col-12"><label class="form-label" for="description">{{ __('messages.tickets.description') }}</label>
            <textarea id="description" name="description" rows="7" class="form-control @error('description') is-invalid @enderror" required>{{ old('description') }}</textarea><x-field-error name="description" /></div>
        <div class="col-12"><label class="form-label" for="attachments">{{ __('messages.tickets.attachments') }}</label>
            <input id="attachments" type="file" name="attachments[]" multiple class="form-control @error('attachments') is-invalid @enderror @error('attachments.*') is-invalid @enderror" accept=".jpg,.jpeg,.png,.webp,.pdf,.txt,.log,.csv,.doc,.docx,.xls,.xlsx">
            <div class="form-text">{{ __('messages.tickets.attachments_hint', ['count' => config('helpdesk.uploads.max_files'), 'mb' => config('helpdesk.uploads.max_kb') / 1024]) }}</div>
            <x-field-error name="attachments" />@foreach ($errors->get('attachments.*') as $msgs)@foreach ($msgs as $m)<div class="invalid-feedback d-block">{{ $m }}</div>@endforeach @endforeach</div>
    </div>
    <div class="mt-4 d-flex gap-2"><button class="btn btn-primary" type="submit"><i class="bi bi-send me-1"></i>{{ __('messages.tickets.submit') }}</button><a class="btn btn-outline-secondary" href="{{ route('tickets.index') }}">{{ __('messages.common.cancel') }}</a></div>
</form></div></div>
@endsection
