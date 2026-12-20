<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'nama_user' => 'Administrator',
                'username'  => 'admin',
                'password'  => 'admin123',
                'role'      => 'admin',
            ],
            [
                'nama_user' => 'Pimpinan Laundry',
                'username'  => 'pimpinan',
                'password'  => 'pimpinan123',
                'role'      => 'pimpinan',
            ],
        ];

        foreach ($users as $data) {
            User::updateOrCreate(
                ['username' => $data['username']],
                [
                    'nama_user' => $data['nama_user'],
                    'password'  => Hash::make($data['password']),
                    'role'      => $data['role'],
                ]
            );

            $this->command->info("✅ User [{$data['role']}] username: {$data['username']} | password: {$data['password']}");
        }
    }
}
