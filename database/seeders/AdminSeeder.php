<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

class AdminSeeder extends Seeder
{
    /**
     * Create the administrator from the ADMIN_* environment values. An
     * existing account is left alone, so reseeding never resets a password.
     */
    public function run(): void
    {
        $email = Str::lower((string) config('marketplace.admin.email'));
        $password = (string) config('marketplace.admin.password');

        if ($email === '' || Str::length($password) < 12) {
            throw new RuntimeException('Set ADMIN_EMAIL and an ADMIN_PASSWORD of at least 12 characters in .env before seeding.');
        }

        $existingUser = User::firstWhere('email', $email);

        if ($existingUser !== null) {
            if ($existingUser->role !== UserRole::Admin) {
                throw new RuntimeException('ADMIN_EMAIL already belongs to an account that is not an administrator.');
            }

            return;
        }

        $admin = new User([
            'name' => config('marketplace.admin.name'),
            'email' => $email,
            'password' => $password,
        ]);
        $admin->role = UserRole::Admin;
        $admin->save();
    }
}
