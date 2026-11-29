<?php

namespace App\Services;

use App\Enums\TicketPriority;
use App\Enums\TicketStatus;
use App\Models\Ticket;
use App\Models\User;
use App\Support\Like;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;

/** Role-scoped ticket search / filtering. Scoping is applied FIRST so filters can never widen access. */
class TicketSearch
{
    public function query(User $user, array $f): Builder
    {
        $q = Ticket::query()->visibleTo($user)->with(['reporter:id,name', 'technician:id,name', 'category:id,name']);

        if (! empty($f['q'])) {
            $term = Like::contains($f['q']);
            $q->where(function (Builder $w) use ($term) {
                $w->whereRaw("reference LIKE ? ESCAPE '!'", [$term])->orWhereRaw("subject LIKE ? ESCAPE '!'", [$term])->orWhereRaw("description LIKE ? ESCAPE '!'", [$term]);
            });
        }
        if (! empty($f['status']) && TicketStatus::tryFrom($f['status'])) {
            $q->where('status', $f['status']);
        }
        if (! empty($f['priority']) && TicketPriority::tryFrom($f['priority'])) {
            $q->where('priority', $f['priority']);
        }
        if (! empty($f['category_id'])) {
            $q->where('category_id', (int) $f['category_id']);
        }
        if ($user->isAdmin()) {
            if (($f['technician_id'] ?? '') === 'none') {
                $q->whereNull('assigned_to_id');
            } elseif (! empty($f['technician_id'])) {
                $q->where('assigned_to_id', (int) $f['technician_id']);
            }
            if (! empty($f['reporter_id'])) {
                $q->where('user_id', (int) $f['reporter_id']);
            }
        }
        if (! empty($f['from'])) {
            $q->whereDate('created_at', '>=', $f['from']);
        }
        if (! empty($f['to'])) {
            $q->whereDate('created_at', '<=', $f['to']);
        }

        $sort = $f['sort'] ?? 'newest';
        match ($sort) {
            'oldest' => $q->oldest('id'),
            'priority' => $q->orderByRaw("CASE priority WHEN 'critical' THEN 4 WHEN 'high' THEN 3 WHEN 'medium' THEN 2 ELSE 1 END DESC")->latest('id'),
            'updated' => $q->latest('updated_at')->latest('id'),
            default => $q->latest('id'),
        };

        return $q;
    }

    public function paginate(User $user, Request $request, int $perPage = 15): LengthAwarePaginator
    {
        $f = $request->only(['q', 'status', 'priority', 'category_id', 'technician_id', 'reporter_id', 'from', 'to', 'sort']);
        foreach (['from', 'to'] as $k) {
            if (! empty($f[$k]) && strtotime((string) $f[$k]) === false) {
                unset($f[$k]);
            }
        }

        return $this->query($user, array_map(fn ($v) => is_array($v) ? null : $v, $f))->paginate($perPage)->withQueryString();
    }
}
