<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        // Super Admin
        User::create([
            'role' => 'admin',
            'pseudo' => 'SuperAdmin',
            'email' => 'admin@example.com',
            'password' => Hash::make('Admin@2024'),
            'auth_provider' => 'email',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        // Admin secondaire
        User::create([
            'role' => 'admin',
            'pseudo' => 'AdminTest',
            'email' => 'admin2@example.com',
            'password' => Hash::make('Admin@2024'),
            'auth_provider' => 'email',
            'status' => 'active',
            'email_verified_at' => now(),
        ]);

        // Client de test
        User::create([
            'role' => 'client',
            'pseudo' => 'ClientTest',
            'email' => 'client@example.com',
            'password' => Hash::make('Client@2024'),
            'birth_date' => '2000-01-01',
            'auth_provider' => 'email',
            'status' => 'active',
            'email_verified_at' => now(),
            'newsletter_subscribed' => true,
        ]);
    }
}
