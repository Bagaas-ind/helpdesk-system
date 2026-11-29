@props(['status'])
<span class="hd-badge {{ $status->badge() }}">{{ $status->label() }}</span>
