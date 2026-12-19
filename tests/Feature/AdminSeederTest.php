<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Config;
use RuntimeException;
use Tests\TestCase;

class AdminSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_throws_exception_in_production_without_admin_password(): void
    {
        $this->app->detectEnvironment(fn () => 'production');
        Config::set('services.admin.email', 'admin@kaeggie.com');
        Config::set('services.admin.password', null);

        $this->expectException(RuntimeException::class);
        $this->expectExceptionMessage('ADMIN_PASSWORD');

        (new AdminSeeder())->run();
    }

    public function test_admin_seeder_creates_admin_with_configured_credentials(): void
    {
        Config::set('services.admin.email', 'boss@kaeggie.com');
        Config::set('services.admin.password', 'SuperSecret#2026');

        $this->seed(AdminSeeder::class);

        $admin = User::where('email', 'boss@kaeggie.com')->first();
        $this->assertNotNull($admin);
        $this->assertSame('admin', $admin->role);
    }
}
