<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class AdminUserSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_seeder_reads_password_from_config(): void
    {
        config(['mixora.admin_demo_password' => 'MotDePasse-Test-2026!']);

        (new AdminUserSeeder())->run();

        $owner = User::query()->where('email', 'irene@mixora.bj')->firstOrFail();
        $manager = User::query()->where('email', 'gestion@mixora.bj')->firstOrFail();

        $this->assertTrue(Hash::check('MotDePasse-Test-2026!', $owner->password));
        $this->assertTrue(Hash::check('MotDePasse-Test-2026!', $manager->password));
    }

    public function test_admin_seeder_refuses_empty_password(): void
    {
        config(['mixora.admin_demo_password' => '']);

        try {
            (new AdminUserSeeder())->run();
            $this->fail('Le seeder aurait dû refuser un mot de passe vide.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('ADMIN_DEMO_PASSWORD', $exception->getMessage());
        }

        $this->assertSame(0, User::query()->count());
    }

    public function test_admin_seeder_refuses_demo_password_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['mixora.admin_demo_password' => 'Mixora2026!']);

        try {
            (new AdminUserSeeder())->run();
            $this->fail('Le seeder aurait dû refuser le mot de passe de démonstration en production.');
        } catch (RuntimeException $exception) {
            $this->assertStringContainsString('mot de passe de démonstration', $exception->getMessage());
        }

        $this->assertSame(0, User::query()->count());
    }

    public function test_admin_seeder_accepts_strong_password_in_production(): void
    {
        $this->app['env'] = 'production';
        config(['mixora.admin_demo_password' => 'Production-Strong-Pass-2026!']);

        (new AdminUserSeeder())->run();

        $owner = User::query()->where('email', 'irene@mixora.bj')->firstOrFail();
        $this->assertTrue(Hash::check('Production-Strong-Pass-2026!', $owner->password));
    }
}
