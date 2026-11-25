<?php

namespace Database\Seeders;

use App\Models\Admin;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /** Creates the first admin only when explicit credentials are configured. */
    public function run(): void
    {
        $username = (string) env('ADMIN_SEED_USERNAME');
        $password = (string) env('ADMIN_SEED_PASSWORD');
        if ($username === '' || strlen($password) < 14) {
            throw new \RuntimeException('Set ADMIN_SEED_USERNAME and an ADMIN_SEED_PASSWORD of at least 14 characters before seeding.');
        }

        Admin::firstOrCreate(
            ['username' => $username],
            ['name' => 'Administrator', 'password' => $password]
        );
    }
}
