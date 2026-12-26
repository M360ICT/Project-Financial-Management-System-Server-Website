<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class ProductionClientSeeder extends Seeder
{
    public function run(): void
    {
        User::query()->updateOrCreate(
            ['email' => 'admin@mohiuddinco.com'],
            [
                'name' => 'M/S. MOHIUDDIN AHMED & CO.',
                'password' => Hash::make('Mohiuddin@2026!'),
                'role' => UserRole::Admin,
                'designation' => 'Administrator',
                'is_active' => true,
            ],
        );
    }
}
