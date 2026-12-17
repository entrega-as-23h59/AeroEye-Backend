<?php

namespace Database\Seeders;

use App\Enums\UserRole;
use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's users.
     */
    public function run(): void
    {
        $users = [
            [
                'name' => 'Super admin hiper mega ultra pro max',
                'email' => 'oreidelas@example.com',
                'password' => 'password',
                'role' => UserRole::SuperAdmin,
                'photo_path' => null,
            ],
            [
                'name' => 'Ana Lima',
                'email' => 'ana.lima@aeroeye.test',
                'password' => 'password',
                'role' => UserRole::Admin,
                'photo_path' => null,
            ],
            [
                'name' => 'Bruno Almeida',
                'email' => 'bruno.almeida@aeroeye.test',
                'password' => 'password',
                'role' => UserRole::Admin,
                'photo_path' => null,
            ],
            [
                'name' => 'Diego Rocha',
                'email' => 'diego.rocha@aeroeye.test',
                'password' => 'password',
                'role' => UserRole::Admin,
                'photo_path' => null,
            ],
            [
                'name' => 'Marina Costa',
                'email' => 'marina.costa@aeroeye.test',
                'password' => 'password',
                'role' => UserRole::Manager,
                'photo_path' => null,
            ],
            [
                'name' => 'Otávio Santos',
                'email' => 'otavio.santos@aeroeye.test',
                'password' => 'password',
                'role' => UserRole::Operator,
                'photo_path' => null,
            ],
            [
                'name' => 'Carla Souza',
                'email' => 'carla.souza@aeroeye.test',
                'password' => 'password',
                'role' => UserRole::Technician,
                'photo_path' => null,
            ],
        ];

        foreach ($users as $data) {
            $user = User::updateOrCreate(
                ['email' => $data['email']],
                $data,
            );

            $user->forceFill(['email_verified_at' => now()])->save();
        }
    }
}
