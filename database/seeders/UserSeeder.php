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
        User::query()->firstOrCreate(
            ['email' => 'admin@example.com'],
            [
                'nama' => 'Admin',
                'alamat' => 'Jakarta',
                'image' => 'profil-pic/default.jpg',
                'password' => Hash::make('password'),
                'role_id' => 1,
                'is_active' => 1,
            ]
        );
    }
}
