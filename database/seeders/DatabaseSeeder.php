<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $accounts = config('polls.seed_accounts');

        foreach (['admin_password', 'analyst_password'] as $passwordKey) {
            if (! is_string($accounts[$passwordKey] ?? null) || $accounts[$passwordKey] === '') {
                throw new RuntimeException('Set ADMIN_PASSWORD and ANALYST_PASSWORD in the local environment before seeding staff accounts.');
            }
        }

        User::updateOrCreate(
            ['username' => $accounts['admin_username']],
            ['name' => 'Администратор', 'role' => User::ROLE_ADMIN, 'password' => $accounts['admin_password']],
        );

        User::updateOrCreate(
            ['username' => $accounts['analyst_username']],
            ['name' => 'Аналитик', 'role' => User::ROLE_ANALYST, 'password' => $accounts['analyst_password']],
        );

        $this->call(MediaSeeder::class);
    }
}
