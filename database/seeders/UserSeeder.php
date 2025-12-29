<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create admin user
        User::create([
            'name' => 'administrator',
            'email' => 'admin@compro.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // Create test user
        User::create([
            'name' => 'user',
            'email' => 'test@example.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        // Create sample UMKM users
        User::create([
            'name' => 'Ayam Taliwang Owner',
            'email' => 'owner@ayamtaliwang.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Laundry Murah Owner',
            'email' => 'owner@laundrymurah.com',
            'password' => Hash::make('password'),
            'email_verified_at' => now(),
        ]);
    }
}
