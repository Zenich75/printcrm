<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PlaywrightSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'e2e-admin@crm.local'],
            [
                'name'                 => 'E2E Admin',
                'role'                 => 'admin',
                'password'             => Hash::make('e2e-password-admin'),
                'must_change_password' => false,
            ]
        );

        User::firstOrCreate(
            ['email' => 'e2e-manager@crm.local'],
            [
                'name'                 => 'E2E Manager',
                'role'                 => 'manager',
                'password'             => Hash::make('e2e-password-manager'),
                'must_change_password' => false,
            ]
        );
    }
}
