<?php

namespace Tests\Feature;

use App\Models\TicketCategory;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_production_seeder_creates_categories_one_admin_and_is_idempotent(): void
    {
        config(['helpdesk.seed_admin.email' => 'boss@example.test', 'helpdesk.seed_admin.password' => 'S3cretPassw0rd!']);
        $this->seed(DatabaseSeeder::class);
        $this->seed(DatabaseSeeder::class);
        $this->assertSame(6, TicketCategory::count());
        $this->assertSame(1, User::where('role', 'admin')->count());
        $this->assertTrue(\Illuminate\Support\Facades\Hash::check('S3cretPassw0rd!', User::where('email', 'boss@example.test')->value('password')));
    }

    public function test_demo_seeder_refuses_to_run_in_production_and_works_elsewhere(): void
    {
        $this->seed(DatabaseSeeder::class);
        $this->app['env'] = 'production';
        app(DemoSeeder::class)->run();
        $this->assertSame(0, User::where('email', 'like', '%.demo@%')->count());

        $this->app['env'] = 'testing';
        app(DemoSeeder::class)->run();
        $this->assertSame(5, User::where('email', 'like', '%.demo@%')->count());
        $this->assertGreaterThan(3, \App\Models\Ticket::count());
    }

    public function test_create_admin_command(): void
    {
        $this->artisan('helpdesk:create-admin', ['email' => 'cli@example.test', '--password' => 'Cl1Passw0rdOk'])->assertSuccessful();
        $u = User::where('email', 'cli@example.test')->firstOrFail();
        $this->assertTrue($u->isAdmin());
        $this->assertNotNull($u->email_verified_at);
        $this->artisan('helpdesk:create-admin', ['email' => 'bad@example.test', '--password' => 'weak'])->assertFailed();
    }
}
