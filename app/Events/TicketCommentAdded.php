<?php

namespace App\Events;

use App\Models\Ticket;
use App\Models\TicketComment;
use App\Models\User;
use Illuminate\Foundation\Events\Dispatchable;

class TicketCommentAdded
{
    use Dispatchable;

    public function __construct(public Ticket $ticket, public TicketComment $comment, public User $author) {}
}
