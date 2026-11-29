@extends('layouts.app')
@section('title', __('messages.nav.categories'))
@section('content')
<h1 class="page-title mb-3">{{ __('messages.nav.categories') }}</h1>
<div class="card mb-3"><div class="card-body"><form method="POST" action="{{ route('admin.categories.store') }}" class="row g-2">@csrf
    <div class="col-md-9"><input name="name" value="{{ old('name') }}" class="form-control @error('name') is-invalid @enderror" placeholder="{{ __('messages.categories.new') }}" required maxlength="100"><x-field-error name="name" /></div>
    <div class="col-md-3"><button class="btn btn-primary w-100"><i class="bi bi-plus-lg me-1"></i>{{ __('messages.common.add') }}</button></div></form></div></div>
<div class="card"><div class="table-responsive"><table class="table align-middle mb-0">
    <thead><tr><th>{{ __('validation.attributes.name') }}</th><th>{{ __('messages.users.tickets') }}</th><th>{{ __('messages.users.state') }}</th><th></th></tr></thead>
    <tbody>@foreach ($categories as $c)
        <tr>
            <td><input form="cat-{{ $c->id }}" name="name" value="{{ $c->name }}" class="form-control form-control-sm" maxlength="100" required></td>
            <td>{{ $c->tickets_count }}</td>
            <td><div class="form-check form-switch"><input form="cat-{{ $c->id }}" type="hidden" name="is_active" value="0"><input form="cat-{{ $c->id }}" class="form-check-input" type="checkbox" name="is_active" value="1" @checked($c->is_active)></div></td>
            <td class="text-end text-nowrap">
                <button form="cat-{{ $c->id }}" class="btn btn-sm btn-outline-primary">{{ __('messages.common.save') }}</button>
                @if ($c->tickets_count === 0)<button form="del-{{ $c->id }}" class="btn btn-sm btn-outline-danger">{{ __('messages.common.delete') }}</button>@endif
            </td>
        </tr>
    @endforeach</tbody></table></div></div>
@foreach ($categories as $c)
    <form id="cat-{{ $c->id }}" method="POST" action="{{ route('admin.categories.update', $c) }}">@csrf @method('PUT')</form>
    <form id="del-{{ $c->id }}" method="POST" action="{{ route('admin.categories.destroy', $c) }}" data-confirm="{{ __('messages.common.confirm') }}">@csrf @method('DELETE')</form>
@endforeach
@endsection
