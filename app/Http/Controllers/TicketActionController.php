<?php

namespace App\Http\Controllers;

use App\Enums\TicketPriority;
use App\Http\Requests\Ticket\AssignTicketRequest;
use App\Http\Requests\Ticket\CommentRequest;
use App\Http\Requests\Ticket\ReopenTicketRequest;
use App\Http\Requests\Ticket\ResolveTicketRequest;
use App\Http\Requests\Ticket\UpdatePriorityRequest;
use App\Models\Ticket;
use App\Models\TicketAttachment;
use App\Models\User;
use App\Services\TicketWorkflowService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Every action: authorize (policy) -> validated input only -> TicketWorkflowService. */
class TicketActionController extends Controller
{
    public function __construct(private TicketWorkflowService $workflow) {}

    public function assign(AssignTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        // AssignTicketRequest authorizes the fresh database actor before validation; the workflow re-checks it.
        $tech = User::findOrFail($request->validated('technician_id'));
        $this->workflow->assign($ticket, $tech, $request->user());

        return back()->with('success', __('messages.tickets.assigned', ['name' => $tech->name]));
    }

    public function priority(UpdatePriorityRequest $request, Ticket $ticket): RedirectResponse
    {
        // UpdatePriorityRequest authorizes the fresh database actor before validation; the workflow re-checks it.
        $this->workflow->changePriority($ticket, TicketPriority::from($request->validated('priority')), $request->user());

        return back()->with('success', __('messages.tickets.priority_updated'));
    }

    public function startWork(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('startWork', $ticket);
        $this->workflow->startWork($ticket, $request->user());

        return back()->with('success', __('messages.tickets.work_started'));
    }

    public function resolve(ResolveTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('resolve', $ticket);
        $this->workflow->resolve($ticket, $request->user(), $request->validated('resolution_notes'));

        return back()->with('success', __('messages.tickets.resolved'));
    }

    public function close(Request $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('confirm', $ticket);
        $note = $request->user()->isAdmin() ? $request->validate(['note' => ['required', 'string', 'max:2000']])['note'] : null;
        $this->workflow->close($ticket, $request->user(), $note);

        return back()->with('success', __('messages.tickets.closed'));
    }

    public function reopen(ReopenTicketRequest $request, Ticket $ticket): RedirectResponse
    {
        $this->authorize('reopen', $ticket);
        $this->workflow->reopen($ticket, $request->user(), $request->validated('reason'));

        return back()->with('success', __('messages.tickets.reopened'));
    }

    public function comment(CommentRequest $request, Ticket $ticket): RedirectResponse
    {
        $user = $request->user();
        $internal = $request->boolean('is_internal');
        $this->authorize($internal ? 'addInternalNote' : 'comment', $ticket);

        // Comment + attachments are saved as one atomic unit inside the service.
        $this->workflow->addComment($ticket, $user, $request->validated('body'), $internal, $request->file('attachments') ?? []);

        return back()->with('success', __($internal ? 'messages.tickets.note_added' : 'messages.tickets.comment_added'));
    }

    public function download(Request $request, Ticket $ticket, TicketAttachment $attachment): StreamedResponse
    {
        $this->authorize('downloadAttachment', [$ticket, $attachment]);

        $path = $attachment->path;
        abort_if(str_contains($path, '..') || ! str_starts_with($path, 'tickets/'.$ticket->id.'/'), 404); // path traversal guard
        // Disk is pinned to the configured uploads disk, never taken from the DB row.
        $disk = Storage::disk((string) config('helpdesk.uploads.disk'));
        abort_unless($disk->exists($path), 404);

        return $disk->download($path, $attachment->original_name, [
            'Content-Type' => 'application/octet-stream', // never render uploads inline
            'X-Content-Type-Options' => 'nosniff',
            'Cache-Control' => 'private, no-store',
        ]);
    }
}
