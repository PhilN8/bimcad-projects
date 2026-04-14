<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Owner / Super Admin
        User::factory()->create([
            'name' => 'Owner',
            'email' => 'owner@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::SuperAdmin,
            'internal_rate' => 0.00,
        ]);

        // Admin / Project Manager
        User::factory()->create([
            'name' => 'Project Manager',
            'email' => 'pm@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Admin,
            'internal_rate' => 25.00,
        ]);

        // Employee 1
        User::factory()->create([
            'name' => 'Alice Employee',
            'email' => 'alice@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Employee,
            'internal_rate' => 15.00,
        ]);

        // Employee 2
        User::factory()->create([
            'name' => 'Bob Employee',
            'email' => 'bob@example.com',
            'password' => Hash::make('password'),
            'role' => UserRole::Employee,
            'internal_rate' => 20.00,
        ]);
    }
}
