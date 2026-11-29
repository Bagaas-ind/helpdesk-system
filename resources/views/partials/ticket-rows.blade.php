@if ($rows->isEmpty())
    <div class="empty-state"><i class="bi bi-inbox"></i><div class="mt-2">{{ __('messages.tickets.empty') }}</div></div>
@else
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th>{{ __('messages.tickets.reference') }}</th><th>{{ __('messages.tickets.subject') }}</th><th>{{ __('messages.tickets.status') }}</th><th>{{ __('messages.tickets.priority') }}</th></tr></thead>
            <tbody>
            @foreach ($rows as $t)
                <tr>
                    <td><a href="{{ route('tickets.show', $t) }}" class="fw-semibold text-decoration-none">{{ $t->reference }}</a></td>
                    <td class="text-truncate" style="max-width:320px">{{ $t->subject }}</td>
                    <td><x-status-badge :status="$t->status" /></td>
                    <td><x-priority-badge :priority="$t->priority" /></td>
                </tr>
            @endforeach
            </tbody>
        </table>
    </div>
@endif
