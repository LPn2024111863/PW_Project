<?php

namespace Database\Factories;

use App\Models\Rental;
use Illuminate\Database\Eloquent\Factories\Factory;
use App\Models\Equipment;
use App\Models\Reservation;
/**
 * @extends Factory<Rental>
 */
class RentalFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $inicio = fake()->dateTimeBetween('-2 weeks', '+1 week');
        $fim = (clone $inicio)->modify('+' . fake()->numberBetween(2, 14) . ' days');

        return [
            'quantidade' => fake()->numberBetween(1, 3),
            'dataInicio' => $inicio,
            'dataFim' => $fim,
            'reservations_id_reservation' => Reservation::factory(),
            'equipments_id_equipment' => Equipment::factory(),
        ];
    }
}
