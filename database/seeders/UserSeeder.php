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
        $users = [
            [
                'name' => 'Firman',
                'password' => Hash::make('admin123'),
            ],
            [
                'name' => 'Budi',
                'password' => Hash::make('admin1234'),
            ],
            [
                'name' => 'Sari',
                'password' => Hash::make('admin12345'),
            ],
        ];

        foreach ($users as $user) {
            User::create($user);
        }
    }
}