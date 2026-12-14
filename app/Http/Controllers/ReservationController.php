<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\Reservation;
use Illuminate\Support\Facades\DB;


class ReservationController extends Controller
{
    public function index(){
        $reservations = Reservation::all();
        return view('reservas', ['reservations' => $reservations]);
    }

    public function active()
    {
        $this->apenasClientes();

        EquipmentReturn::atualizarAtrasados();

        $reservation = Reservation::activeFor(auth()->user());
        $reservation?->load(['rentals.equipment', 'rentals.equipmentReturn']);

        // Equipamentos que podem ser adicionados à reserva
        $equipments = Equipment::where('disponivel', true)
            ->where('stock', '>', 0)
            ->orderBy('nome')
            ->get();

        return view('reserva_ativa', [
            'reservation' => $reservation,
            'equipments' => $equipments,
        ]);
    }

    public function show($id)
    {
        $reservation = Reservation::with(['rentals.equipment', 'rentals.equipmentReturn', 'user'])->findOrFail($id);
        $user = auth()->user();

        if ($reservation->users_id_user !== $user->id && $user->papel !== 'Administrador') {
            abort(403, 'Não tens permissão para ver esta reserva.');
        }

        $ativa = Reservation::activeFor($reservation->user);

        return view('show_reserva', [
            'reservation' => $reservation,
            'isActive' => $ativa && $ativa->id === $reservation->id,
        ]);
    }

    public function destroy($id)
    {
        $this->apenasClientes();

        $reservation = Reservation::with(['rentals.equipmentReturn'])->findOrFail($id);

        if ($reservation->users_id_user !== auth()->id()) {
            abort(403, 'Não tens permissão para cancelar esta reserva.');
        }

        if ($reservation->concluded) {
            return redirect('/reservas/ativa')->with('msg', 'Não é possível cancelar uma reserva concluída.');
        }

        if ($reservation->rentals->contains(fn ($rental) => ! $rental->isCancelable())) {
            return redirect('/reservas/ativa')
                ->with('msg', 'Não é possível cancelar a reserva: há equipamentos que já foram levantados.');
        }

        DB::transaction(function () use ($reservation) {
            foreach ($reservation->rentals as $rental) {
                $rental->restoreStock();
            }

            // Alugueres e devoluções são eliminados em cascata
            $reservation->delete();
        });

        return redirect('/equipamentos')->with('msg', 'Reserva cancelada com sucesso!');
    }

}
