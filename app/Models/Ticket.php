<?php

namespace App\Models;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Traits\FillsTenantId;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use LogicException;

class Ticket extends Model
{
    use HasFactory, SoftDeletes, FillsTenantId;

    /**
     * Only content fields are mass-assignable. status, priority, assignee, owner,
     * resolution data and timestamps can ONLY be changed through TicketWorkflowService.
     */
    protected $fillable = ['subject', 'description', 'category_id'];

    /** When false, any attempt to change `status` on an existing ticket throws. */
    protected static bool $statusChangesAllowed = false;

    protected static function booted(): void
    {
        static::updating(function (Ticket $ticket) {
            if ($ticket->isDirty('status') && ! static::$statusChangesAllowed) {
                throw new LogicException('Ticket status may only be changed through TicketWorkflowService.');
            }
        });
    }

    /** Run a callback in which status changes are permitted (used only by the workflow service). */
    public static function withStatusChangesAllowed(callable $callback): mixed
    {
        $previous = static::$statusChangesAllowed;
        static::$statusChangesAllowed = true;
        try {
            return $callback();
        } finally {
            static::$statusChangesAllowed = $previous;
        }
    }

    protected function casts(): array
    {
        return [
            'priority' => TicketPriority::class,
            'status' => TicketStatus::class,
            'assigned_at' => 'datetime',
            'resolved_at' => 'datetime',
            'closed_at' => 'datetime',
        ];
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function technician(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_to_id');
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(TicketCategory::class, 'category_id');
    }

    public function comments(): HasMany
    {
        return $this->hasMany(TicketComment::class)->oldest();
    }

    public function activities(): HasMany
    {
        return $this->hasMany(TicketActivity::class)->latest('id');
    }

    public function statusHistories(): HasMany
    {
        return $this->hasMany(TicketStatusHistory::class)->latest('id');
    }

    public function attachments(): HasMany
    {
        return $this->hasMany(TicketAttachment::class);
    }

    public function scopeVisibleTo(Builder $q, User $user): Builder
    {
        if ($user->isAdmin()) {
            return $q;
        }
        if ($user->isTechnician()) {
            return $q->where('assigned_to_id', $user->id);
        }

        return $q->where('user_id', $user->id);
    }

    public function isFinished(): bool
    {
        return $this->status === TicketStatus::CLOSED;
    }
}
