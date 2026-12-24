<?php

namespace Tests\Feature\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use RuntimeException;
use Tests\TestCase;

class DatabaseSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeding_twice_creates_one_admin_and_no_duplicates(): void
    {
        config(['marketplace.admin' => ['name' => 'Admin', 'email' => 'Admin@example.com', 'password' => 'long-enough-1']]);
        $this->seed(DatabaseSeeder::class);
        config(['marketplace.admin.password' => 'another-password-2']);

        $this->seed(DatabaseSeeder::class);

        $admin = User::sole();
        $this->assertSame('admin@example.com', $admin->email);
        $this->assertSame(UserRole::Admin, $admin->role);
        $this->assertTrue(Hash::check('long-enough-1', $admin->password));
        $this->assertDatabaseCount('cities', 3);
        $this->assertDatabaseCount('categories', 5);
    }

    public function test_refuses_to_create_an_admin_with_a_short_password(): void
    {
        config(['marketplace.admin' => ['name' => 'Admin', 'email' => 'admin@example.com', 'password' => 'short']]);

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }

    public function test_refuses_to_reuse_the_email_of_an_ordinary_account(): void
    {
        User::factory()->create(['email' => 'asha@example.com']);
        config(['marketplace.admin' => ['name' => 'Admin', 'email' => 'asha@example.com', 'password' => 'long-enough-1']]);

        $this->expectException(RuntimeException::class);

        $this->seed(DatabaseSeeder::class);
    }
}
