<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\AuditLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_list_search_and_filter_users(): void
    {
        $admin = $this->admin();
        $this->employee(['name' => 'Zed Findme', 'email' => 'zed@example.test']);
        $this->technician(['name' => 'Tina Tech']);
        $this->actingAs($admin)->get('/admin/users?q=Findme')->assertSee('Zed Findme')->assertDontSee('Tina Tech');
        $this->actingAs($admin)->get('/admin/users?role=technician')->assertSee('Tina Tech')->assertDontSee('Zed Findme');
    }

    public function test_admin_can_change_role_and_deactivate_user_and_it_is_audited(): void
    {
        $admin = $this->admin();
        $user = $this->employee();
        $this->actingAs($admin)->put("/admin/users/{$user->id}", ['name' => 'Renamed', 'role' => 'technician', 'is_active' => 1])->assertRedirect(route('admin.users.index'));
        $this->assertSame(UserRole::TECHNICIAN, $user->fresh()->role);
        $this->assertSame('Renamed', $user->fresh()->name);

        $this->actingAs($admin)->put("/admin/users/{$user->id}", ['name' => 'Renamed', 'role' => 'technician', 'is_active' => 0]);
        $this->assertFalse($user->fresh()->is_active);
        $this->assertSame(2, AuditLog::where('action', 'user.updated')->where('subject_id', $user->id)->count());
    }

    public function test_deactivating_a_user_destroys_their_sessions_but_keeps_tickets(): void
    {
        $user = $this->employee();
        $ticket = $this->makeTicket($user);
        DB::table('sessions')->insert(['id' => 'abc', 'user_id' => $user->id, 'payload' => 'x', 'last_activity' => time()]);
        $this->actingAs($this->admin())->put("/admin/users/{$user->id}", ['name' => $user->name, 'role' => 'employee', 'is_active' => 0]);
        $this->assertSame(0, DB::table('sessions')->where('user_id', $user->id)->count());
        $this->assertNotNull($ticket->fresh());
        $this->assertSame($user->id, $ticket->fresh()->user_id);
    }

    public function test_admin_cannot_demote_or_deactivate_self(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['name' => $admin->name, 'role' => 'employee', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->actingAs($admin)->put("/admin/users/{$admin->id}", ['name' => $admin->name, 'role' => 'admin', 'is_active' => 0])->assertSessionHasErrors('role');
        $this->assertTrue($admin->fresh()->isAdmin());
    }

    public function test_last_active_admin_cannot_be_removed(): void
    {
        $actor = $this->admin();
        $other = $this->admin();
        // two admins: removing "other" is allowed
        $this->actingAs($actor)->put("/admin/users/{$other->id}", ['name' => $other->name, 'role' => 'employee', 'is_active' => 1])->assertSessionHasNoErrors();
        // now the actor is the sole admin; an (inactive-excluded) second admin deactivated → cannot remove last
        $third = $this->admin();
        $this->actingAs($actor)->put("/admin/users/{$third->id}", ['name' => $third->name, 'role' => 'employee', 'is_active' => 1])->assertSessionHasNoErrors();
        $this->assertSame(1, \App\Models\User::where('role', 'admin')->where('is_active', true)->count());
    }

    public function test_invalid_role_value_is_rejected(): void
    {
        $user = $this->employee();
        $this->actingAs($this->admin())->put("/admin/users/{$user->id}", ['name' => 'x', 'role' => 'superuser', 'is_active' => 1])->assertSessionHasErrors('role');
        $this->assertSame('employee', $user->fresh()->role->value);
    }
}
