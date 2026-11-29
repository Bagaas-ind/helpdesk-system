<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class ProfileTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_and_update(): void
    {
        $u = $this->employee();
        $this->actingAs($u)->get('/profile')->assertOk()->assertSee($u->email);
        $this->actingAs($u)->put('/profile', ['name' => 'Updated Name', 'locale' => 'en'])->assertSessionHas('success');
        $this->assertSame('Updated Name', $u->fresh()->name);
        $this->assertSame('en', $u->fresh()->locale);
    }

    public function test_password_change_requires_current_password_and_policy(): void
    {
        $u = $this->employee();
        $this->actingAs($u)->put('/profile/password', ['current_password' => 'wrong', 'password' => 'N3wSecurePassw0rd', 'password_confirmation' => 'N3wSecurePassw0rd'])->assertSessionHasErrors('current_password');
        $this->actingAs($u)->put('/profile/password', ['current_password' => 'Password123!', 'password' => 'weak', 'password_confirmation' => 'weak'])->assertSessionHasErrors('password');
        $this->actingAs($u)->put('/profile/password', ['current_password' => 'Password123!', 'password' => 'Password123!', 'password_confirmation' => 'Password123!'])->assertSessionHasErrors('password'); // must differ
        $this->assertTrue(Hash::check('Password123!', $u->fresh()->password));

        $this->actingAs($u)->put('/profile/password', ['current_password' => 'Password123!', 'password' => 'N3wSecurePassw0rd', 'password_confirmation' => 'N3wSecurePassw0rd'])->assertSessionHasNoErrors();
        $this->assertTrue(Hash::check('N3wSecurePassw0rd', $u->fresh()->password));
    }

    public function test_changing_password_signs_out_other_sessions(): void
    {
        $u = $this->employee();
        $this->post('/login', ['email' => $u->email, 'password' => 'Password123!'])->assertRedirect(route('dashboard'));
        $this->get('/dashboard')->assertOk(); // session now carries the password hash

        // password changed elsewhere (another device / reset flow)
        $u->forceFill(['password' => 'Different1Passw0rd'])->save();

        $this->app['auth']->forgetGuards(); // the test client shares one container; a real second request starts fresh
        $this->get('/dashboard')->assertRedirect(route('login'));
        $this->assertGuest();
    }
}
