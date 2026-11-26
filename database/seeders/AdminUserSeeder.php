<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $name = env('BRAINBOX_ADMIN_NAME');
        $email = env('BRAINBOX_ADMIN_EMAIL');
        $password = env('BRAINBOX_ADMIN_PASSWORD');

        if (! $name || ! $email || ! $password) {
            throw new RuntimeException(
                'Admin credentials are missing from the environment file.'
            );
        }

        if (strlen($password) < 12) {
            throw new RuntimeException(
                'Admin password must be at least 12 characters.'
            );
        }

        $admin = User::firstOrNew([
            'email' => $email,
        ]);

        $admin->forceFill([
            'name' => $name,
            'password' => $password,
            'role' => 'admin',
        ]);

        $admin->save();
    }
}