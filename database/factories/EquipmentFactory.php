<?php

namespace Database\Factories;

use App\Models\Equipment;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\User;

/**
 * @extends Factory<Equipment>
 */
class EquipmentFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $machines = [
            ['Escavadora Giratória 3T', 'Caterpillar', 'Mini escavadora para abertura de valas.'],
            ['Betoneira Elétrica 350L', 'Altrad', 'Betoneira robusta para obra civil.'],
            ['Gerador Trifásico 15kVA', 'Honda', 'Gerador silencioso a diesel.'],
            ['Martelo Demolidor 16kg', 'Bosch', 'Martelo demolidor SDS-Max de alta potência.'],
            ['Placa Vibratória 90kg', 'Wacker Neuson', 'Compactador de solos e pavimentos.'],
            ['Andaime Tubular 6m', 'Layher', 'Conjunto modular em aço galvanizado.'],
        ];

        $item = fake()->randomElement($machines);

        return [
            'nome' => $item[0],
            'fabricante' => $item[1],
            'descricaoEquipamento' => $item[2],
            'disponivel' => fake()->boolean(85),
            'stock' => fake()->numberBetween(1, 10),
            'users_id_user' => User::factory(['papel' => 'Responsável']),
        ];
    }
}
