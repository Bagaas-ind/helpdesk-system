@extends('layouts.app')
@section('title', __('messages.nav.notifications'))
@section('content')
<div class="d-flex justify-content-between align-items-center mb-3"><h1 class="page-title">{{ __('messages.nav.notifications') }}</h1>
    <form method="POST" action="{{ route('notifications.read-all') }}">@csrf<button class="btn btn-outline-secondary btn-sm">{{ __('messages.notifications.mark_all') }}</button></form></div>
<div class="card">
    @forelse ($notifications as $n)
        <form method="POST" action="{{ route('notifications.read', $n->id) }}">@csrf
            <button class="btn text-start w-100 border-0 border-bottom rounded-0 py-3 {{ $n->read_at ? '' : 'bg-light' }}">
                <div class="d-flex justify-content-between"><strong>{{ __('messages.notify.'.($n->data['event'] ?? 'comment').'.title') }} · {{ $n->data['reference'] ?? '' }}</strong><small class="text-muted-2">{{ $n->created_at->diffForHumans() }}</small></div>
                <div class="text-muted-2">{{ $n->data['subject'] ?? '' }}@if (! empty($n->data['actor'])) — {{ $n->data['actor'] }}@endif</div>
            </button>
        </form>
    @empty
        <div class="empty-state"><i class="bi bi-bell-slash"></i><div class="mt-2">{{ __('messages.notifications.empty') }}</div></div>
    @endforelse
    @if ($notifications->hasPages())<div class="card-footer bg-white">{{ $notifications->links() }}</div>@endif
</div>
@endsection
