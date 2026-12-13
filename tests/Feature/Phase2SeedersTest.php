<?php

namespace Tests\Feature;

use App\Models\CardTemplate;
use App\Models\Setting;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoSeeder;
use Database\Seeders\InitialAdminSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use RuntimeException;
use Tests\TestCase;

class Phase2SeedersTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_creates_no_duplicates(): void
    {
        $this->seed(DatabaseSeeder::class);
        $firstUsers = User::query()->count();
        $firstSettings = Setting::query()->count();
        $firstTemplates = CardTemplate::query()->count();

        $this->seed(DatabaseSeeder::class);

        $this->assertSame($firstUsers, User::query()->count());
        $this->assertSame($firstSettings, Setting::query()->count());
        $this->assertSame($firstTemplates, CardTemplate::query()->count());

        $template = CardTemplate::query()->first();
        $this->assertNotNull($template);
        $this->assertFalse($template->official_confirmed);
        $this->assertTrue($template->is_active);
    }

    public function test_demo_seeder_aborts_outside_local_and_testing(): void
    {
        $this->app['env'] = 'production';

        $this->expectException(RuntimeException::class);
        (new DemoSeeder)->run();
    }

    public function test_initial_admin_seeder_refuses_weak_password_outside_local(): void
    {
        $this->app['env'] = 'production';
        putenv('INITIAL_ADMIN_EMAIL=admin@cvsu.edu.ph');
        putenv('INITIAL_ADMIN_PASSWORD=password');

        try {
            $this->expectException(RuntimeException::class);
            (new InitialAdminSeeder)->run();
        } finally {
            putenv('INITIAL_ADMIN_EMAIL');
            putenv('INITIAL_ADMIN_PASSWORD');
        }
    }
}
