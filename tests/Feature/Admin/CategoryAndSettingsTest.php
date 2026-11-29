<?php

namespace Tests\Feature\Admin;

use App\Models\Setting;
use App\Models\TicketCategory;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CategoryAndSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_manages_categories(): void
    {
        $admin = $this->admin();
        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Cloud Services'])->assertSessionHasNoErrors();
        $cat = TicketCategory::where('name', 'Cloud Services')->firstOrFail();
        $this->assertSame('cloud-services', $cat->slug);

        $this->actingAs($admin)->post('/admin/categories', ['name' => 'Cloud Services'])->assertSessionHasErrors('name'); // unique
        $this->actingAs($admin)->put("/admin/categories/{$cat->id}", ['name' => 'Cloud', 'is_active' => 0])->assertSessionHasNoErrors();
        $this->assertSame('Cloud', $cat->fresh()->name);
        $this->assertFalse($cat->fresh()->is_active);

        $this->actingAs($admin)->delete("/admin/categories/{$cat->id}");
        $this->assertDatabaseMissing('ticket_categories', ['id' => $cat->id]);
    }

    public function test_category_with_tickets_cannot_be_deleted(): void
    {
        $ticket = $this->makeTicket();
        $this->actingAs($this->admin())->delete("/admin/categories/{$ticket->category_id}")->assertSessionHas('warning');
        $this->assertDatabaseHas('ticket_categories', ['id' => $ticket->category_id]);
    }

    public function test_inactive_category_disappears_from_new_ticket_form(): void
    {
        $emp = $this->employee();
        $active = TicketCategory::factory()->create(['name' => 'Visible Cat']);
        TicketCategory::factory()->create(['name' => 'Hidden Cat', 'is_active' => false]);
        $this->actingAs($emp)->get('/tickets/create')->assertSee('Visible Cat')->assertDontSee('Hidden Cat');
    }

    public function test_admin_updates_settings_and_they_take_effect(): void
    {
        $this->seedSettings();
        $this->actingAs($this->admin())->put('/admin/settings', [
            'org_name' => 'Acme Corp', 'support_email' => 'it@acme.test', 'default_locale' => 'en', 'allow_registration' => '0', 'allowed_email_domain' => '@Acme.test',
        ])->assertSessionHasNoErrors();
        $this->assertSame('Acme Corp', Setting::get('org_name'));
        $this->assertSame('acme.test', Setting::get('allowed_email_domain'));
        $this->assertFalse(Setting::bool('allow_registration'));
        auth()->logout();
        $this->get('/register')->assertForbidden();
        $this->get('/login')->assertSee('Sign in'); // new default locale applies to visitors without a preference
    }

    public function test_settings_validation(): void
    {
        $this->actingAs($this->admin())->put('/admin/settings', ['org_name' => '', 'default_locale' => 'fr', 'allowed_email_domain' => 'not a domain!'])
            ->assertSessionHasErrors(['org_name', 'default_locale', 'allowed_email_domain']);
    }
}
