<?php

namespace Database\Seeders;

use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\Rental;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\Seeder;

class ReservationSeeder extends Seeder
{
    public function run(): void
    {
        $clientes = User::where('papel', 'Cliente')->get();
        $equipments = Equipment::all();

        foreach ($clientes as $cliente) {
            $reservations = Reservation::factory()->count(2)->create([
                'users_id_user' => $cliente->id,
            ]);

            foreach ($reservations as $reservation) {
                $selectedEquipments = $equipments->random(rand(1, 3));

                foreach ($selectedEquipments as $equipment) {
                    $rental = Rental::factory()->create([
                        'reservations_id_reservation' => $reservation->id,
                        'equipments_id_equipment' => $equipment->id,
                    ]);

                    EquipmentReturn::factory()->create([
                        'rentals_id_rental' => $rental->id,
                    ]);
                }

                // A reserva fica concluída se todos os alugueres calharam como devolvidos
                $reservation->refreshConcluded();
            }
        }
    }
}
