<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email    = env('ADMIN_EMAIL', 'admin@crm.local');
        $password = env('ADMIN_PASSWORD', Str::password(12));

        User::firstOrCreate(
            ['email' => $email],
            [
                'name'                 => 'Admin',
                'role'                 => 'admin',
                'password'             => Hash::make($password),
                'must_change_password' => true,
            ]
        );

        $this->command->warn("Admin: {$email} / Password: {$password}");
        $this->command->comment('Change this password after first login!');
    }
}
