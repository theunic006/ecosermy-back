<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UnidadesUsersSeeder extends Seeder
{
    public function run(): void
    {
        $usuarios = [
            [
                'name' => 'Usuario Oficina Central',
                'email' => 'oficina@ecosermy.com',
                'password' => Hash::make('password'),
                'unidad' => 'OFICINA CENTRAL',
            ],
            [
                'name' => 'Usuario Volcan',
                'email' => 'volcan@ecosermy.com',
                'password' => Hash::make('password'),
                'unidad' => 'VOLCAN',
            ],
            [
                'name' => 'Usuario Alpayana',
                'email' => 'alpayana@ecosermy.com',
                'password' => Hash::make('password'),
                'unidad' => 'ALPAYANA',
            ],
            [
                'name' => 'Usuario Chinalco',
                'email' => 'chinalco@ecosermy.com',
                'password' => Hash::make('password'),
                'unidad' => 'CHINALCO',
            ],
        ];

        foreach ($usuarios as $userData) {
            User::firstOrCreate(
                ['email' => $userData['email']],
                $userData
            );
        }
    }
}
