<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class AdminUsersSeeder extends Seeder
{
    public function run(): void
    {
        $admins = [
            [
                'name' => 'أحمد محمود',
                'email' => 'admin1@skillswap.com',
                'password' => 'Admin@123456',
                'role' => 'admin',
            ],
            [
                'name' => 'سارة خالد',
                'email' => 'admin2@skillswap.com',
                'password' => 'Admin@123456',
                'role' => 'admin',
            ],
        ];

        foreach ($admins as $admin) {
            User::updateOrCreate(
                ['email' => $admin['email']],
                [
                    'name' => $admin['name'],
                    'password' => Hash::make($admin['password']),
                    'role' => $admin['role'],
                ]
            );
        }
    }
}