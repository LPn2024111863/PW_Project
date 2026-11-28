<?php

namespace Database\Factories;

use App\Models\EquipmentReturn;
use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<EquipmentReturn>
 */
class EquipmentReturnFactory extends Factory
{
    protected $model = EquipmentReturn::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'data_devolucao' => fake()->dateTimeBetween('-5 days', '+10 days'),
            'estado' => fake()->randomElement(['Pendente', 'Ativo', 'Devolvido', 'Atrasado']),
            'rentals_id_rental' => Rental::factory(),
        ];
    }
}
