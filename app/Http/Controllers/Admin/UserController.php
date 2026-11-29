<?php

namespace App\Http\Controllers\Admin;

use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Services\AuditLogger;
use App\Support\Like;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $users = User::query()->where('tenant_id', $request->user()->tenant_id)
            ->when($request->filled('q'), function ($q) use ($request) {
                $term = Like::contains((string) $request->input('q'));
                $q->where(fn ($w) => $w->whereRaw("name LIKE ? ESCAPE '!'", [$term])->orWhereRaw("email LIKE ? ESCAPE '!'", [$term]));
            })
            ->when(UserRole::tryFrom((string) $request->input('role')), fn ($q, $role) => $q->where('role', $role->value))
            ->when($request->input('active') !== null && $request->input('active') !== '', fn ($q) => $q->where('is_active', $request->boolean('active')))
            ->withCount(['reportedTickets', 'assignedTickets'])
            ->orderBy('name')->paginate(15)->withQueryString();

        return view('admin.users.index', compact('users'));
    }

    public function edit(User $user): View
    {
        abort_unless($user->tenant_id === request()->user()->tenant_id, 404);

        return view('admin.users.edit', ['target' => $user->loadCount(['reportedTickets', 'assignedTickets'])]);
    }

    public function update(UpdateUserRequest $request, User $user, AuditLogger $audit): RedirectResponse
    {
        abort_unless($user->tenant_id === $request->user()->tenant_id, 404);

        $data = $request->validated();
        $newRole = UserRole::from($data['role']);
        $active = (bool) $data['is_active'];
        $actor = $request->user();

        DB::transaction(function () use ($user, $data, $newRole, $active, $actor, $audit) {
            // Lock admins so two concurrent requests cannot both remove "the last" admin.
            $adminCount = User::where('tenant_id', $actor->tenant_id)->where('role', UserRole::ADMIN->value)->where('is_active', true)->lockForUpdate()->count();
            $removesAdmin = $user->isAdmin() && $user->is_active && ($newRole !== UserRole::ADMIN || ! $active);

            if ($user->is($actor) && ($newRole !== $actor->role || ! $active)) {
                throw ValidationException::withMessages(['role' => __('messages.users.cannot_change_self')]);
            }
            if ($removesAdmin && $adminCount <= 1) {
                throw ValidationException::withMessages(['role' => __('messages.users.last_admin')]);
            }

            $before = ['role' => $user->role->value, 'is_active' => $user->is_active, 'name' => $user->name];
            $user->name = $data['name'];
            $user->forceFill(['role' => $newRole, 'is_active' => $active])->save();
            // Deactivate = keep the account and ALL ticket history; just block access and kill remember-me tokens.
            if (! $active) {
                $user->forceFill(['remember_token' => null])->saveQuietly();
                DB::table('sessions')->where('user_id', $user->id)->delete();
            }
            $audit->log('user.updated', $actor, $user, ['before' => $before, 'after' => ['role' => $newRole->value, 'is_active' => $active, 'name' => $data['name']]]);
        });

        return redirect()->route('admin.users.index')->with('success', __('messages.users.updated'));
    }
}
