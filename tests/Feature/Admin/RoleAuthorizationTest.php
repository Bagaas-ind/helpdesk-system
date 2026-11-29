<?php

namespace Tests\Feature\Admin;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public static function adminGetRoutes(): array
    {
        return [['/admin/users'], ['/admin/invitations'], ['/admin/categories'], ['/admin/reports'], ['/admin/reports/export'], ['/admin/audit-logs'], ['/admin/settings']];
    }

    /** @dataProvider adminGetRoutes */
    #[\PHPUnit\Framework\Attributes\DataProvider('adminGetRoutes')]
    public function test_non_admins_are_forbidden_from_every_admin_page(string $url): void
    {
        $this->actingAs($this->employee())->get($url)->assertForbidden();
        $this->actingAs($this->technician())->get($url)->assertForbidden();
    }

    #[\PHPUnit\Framework\Attributes\DataProvider('adminGetRoutes')]
    public function test_admin_can_open_every_admin_page(string $url): void
    {
        $this->seedSettings();
        $this->makeTicket();
        $res = $this->actingAs($this->admin())->get($url);
        $res->assertOk();
    }

    public function test_non_admins_cannot_perform_admin_write_actions(): void
    {
        $victim = $this->employee();
        $cat = $this->category();
        foreach ([$this->employee(), $this->technician()] as $u) {
            $this->actingAs($u);
            $this->put("/admin/users/{$victim->id}", ['name' => 'x', 'role' => 'admin', 'is_active' => 1])->assertForbidden();
            $this->post('/admin/invitations', ['email' => 'new@example.test'])->assertForbidden();
            $this->post('/admin/categories', ['name' => 'Hacked'])->assertForbidden();
            $this->put("/admin/categories/{$cat->id}", ['name' => 'Hacked'])->assertForbidden();
            $this->delete("/admin/categories/{$cat->id}")->assertForbidden();
            $this->put('/admin/settings', ['org_name' => 'x', 'default_locale' => 'en'])->assertForbidden();
        }
        $this->assertSame('employee', $victim->fresh()->role->value);
        $this->assertDatabaseMissing('ticket_categories', ['name' => 'Hacked']);
    }

    public function test_employee_cannot_see_staff_navigation(): void
    {
        $this->actingAs($this->employee())->get('/dashboard')->assertOk()->assertDontSee(route('admin.users.index'))->assertDontSee(route('admin.audit.index'));
        $this->actingAs($this->admin())->get('/dashboard')->assertSee(route('admin.users.index'))->assertSee(route('admin.audit.index'));
    }

    public function test_role_middleware_rejects_inactive_admin(): void
    {
        $admin = $this->admin(['is_active' => false]);
        $this->actingAs($admin)->get('/admin/users')->assertRedirect(route('login'));
    }
}
