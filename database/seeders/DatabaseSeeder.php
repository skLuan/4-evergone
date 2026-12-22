<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database. Seguro de correr varias veces.
     */
    public function run(): void
    {
        $admin = config('site.bootstrap_admin');

        User::query()->firstOrCreate(
            ['email' => $admin['email']],
            [
                'name' => $admin['name'],
                'password' => $admin['password'],
                'role' => UserRole::Admin,
                'email_verified_at' => now(),
            ],
        );

        $this->call([PageSeeder::class, RedirectSeeder::class]);
    }
}
