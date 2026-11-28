<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class EquipmentSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $responsaveis = User::where('papel', 'Responsável')->get();

        foreach ($responsaveis as $responsavel) {
            Equipment::factory()->count(4)->create([
                'users_id_user' => $responsavel->id,
            ]);
        }
    }
}
