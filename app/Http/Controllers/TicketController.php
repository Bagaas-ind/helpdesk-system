<?php

namespace App\Http\Controllers;

use App\Http\Requests\Ticket\StoreTicketRequest;
use App\Models\Ticket;
use App\Models\TicketCategory;
use App\Models\User;
use App\Services\TicketSearch;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TicketController extends Controller
{
    public function index(Request $request, TicketSearch $search): View
    {
        $this->authorize('viewAny', Ticket::class);
        $user = $request->user();

        return view('tickets.index', [
            'tickets' => $search->paginate($user, $request),
            'categories' => TicketCategory::where('tenant_id', $user->tenant_id)->orderBy('name')->get(['id', 'name']),
            'technicians' => $user->isAdmin() ? User::where('tenant_id', $user->tenant_id)->technicians()->active()->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }

    public function create(): View
    {
        $this->authorize('create', Ticket::class);

        return view('tickets.create', ['categories' => TicketCategory::where('tenant_id', request()->user()->tenant_id)->where('is_active', true)->orderBy('name')->get()]);
    }

    public function store(StoreTicketRequest $request, TicketWorkflowService $workflow): RedirectResponse
    {
        // Ticket + attachments are saved as one atomic unit inside the service.
        $ticket = $workflow->create($request->user(), $request->validated(), $request->file('attachments') ?? []);

        return redirect()->route('tickets.show', $ticket)->with('success', __('messages.tickets.created_flash', ['reference' => $ticket->reference]));
    }

    public function show(Request $request, Ticket $ticket): View
    {
        $this->authorize('view', $ticket);
        $user = $request->user();
        $internal = $user->can('viewInternal', $ticket);

        $ticket->load(['reporter', 'technician', 'category', 'statusHistories.actor']);
        $comments = $ticket->comments()->with(['author:id,name,role', 'attachments' => fn ($q) => $internal ? $q : $q->where('is_internal', false)])
            ->when(! $internal, fn ($q) => $q->where('is_internal_note', false))->get();
        $attachments = $ticket->attachments()->with('uploader:id,name')->when(! $internal, fn ($q) => $q->where('is_internal', false))->get();

        return view('tickets.show', [
            'ticket' => $ticket,
            'comments' => $comments,
            'attachments' => $attachments,
            'canViewInternal' => $internal,
            'activities' => $user->isAdmin() ? $ticket->activities()->with('actor:id,name')->limit(50)->get() : collect(),
            'technicians' => $user->isAdmin() ? User::where('tenant_id', $user->tenant_id)->technicians()->active()->orderBy('name')->get(['id', 'name']) : collect(),
        ]);
    }
}
