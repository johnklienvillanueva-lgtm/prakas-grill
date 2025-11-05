<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            MenuSeeder::class,
        ]);

        User::firstOrCreate(
            ['email' => 'admin@prakasgrill.local'],
            [
                'name' => 'Admin User',
                'password' => Hash::make('Password123'),
                'role' => 'admin',
            ]
        );
    }
}
