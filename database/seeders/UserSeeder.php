<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'Admin Sistema',
            'email' => 'admin@equiprent.pt',
            'password' => Hash::make('password'),
            'papel' => 'Administrador',
        ]);

        User::factory()->create([
            'name' => 'AçorMáquinas Lda',
            'email' => 'responsavel@equiprent.pt',
            'password' => Hash::make('password'),
            'papel' => 'Responsável',
        ]);

        User::factory()->create([
            'name' => 'João Construtor',
            'email' => 'cliente@equiprent.pt',
            'password' => Hash::make('password'),
            'papel' => 'Cliente',
        ]);

        User::factory()->count(2)->create(['papel' => 'Responsável']);
        User::factory()->count(5)->create(['papel' => 'Cliente']);
    }
}
