<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\Reservation;
use Illuminate\Http\Request;


class ReservationApiController extends Controller
{


    public function index(Request $request){
        $user = $request->user();
        if ($user->papel !== 'Administrador') {
            $reservations = $user->reservations;
        } else {
            $reservations = Reservation::all();
        }
        return response()->json($reservations, 200);
    }

    public function active(Request $request)
    {
        if ($request->user()->papel !== 'Cliente') {
            return response()->json([
                'message' => 'Apenas clientes podem ter reservas ativas.',
            ], 403);
        }

        $reservation = Reservation::activeFor($request->user());
        $reservation?->load(['rentals.equipment', 'rentals.equipmentReturn']);

        // Equipamentos que podem ser adicionados à reserva
        $equipments = Equipment::where('disponivel', true)
            ->where('stock', '>', 0)
            ->orderBy('nome')
            ->get();

        return response()->json([
            'reservation' => $reservation,
            'equipments'  => $equipments,
        ],200);
    }

    public function show(Request $request,$id)
    {
        $reservation = Reservation::with(['rentals.equipment', 'rentals.equipmentReturn', 'user'])->findOrFail($id);
        $user = $request->user();

        if ($reservation->users_id_user !== $user->id && $user->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Não tens permissão para ver esta reserva.',
            ], 403);
        }

        $ativa = Reservation::activeFor($reservation->user);

        return response()->json([
            'data'     => $reservation,
            'isActive' => $ativa && $ativa->id === $reservation->id,
        ], 200);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->papel !== 'Cliente') {
            return response()->json([
                'message' => 'Apenas clientes podem cancelar reservas.',
            ], 403);
        }

        $reservation = Reservation::with(['rentals.equipmentReturn'])->findOrFail($id);

        if ($reservation->users_id_user !== $request->user()->id) {
            return response()->json([
                'message' => 'Não tens permissão para cancelar esta reserva.',
            ], 403);
        }

        if ($reservation->concluded) {
            return response()->json([
                'message' => 'Não é possível cancelar uma reserva concluída.',
            ], 422);
        }

        if ($reservation->rentals->contains(fn ($rental) => ! $rental->isCancelable())) {
            return response()->json([
                'message' => 'Não é possível cancelar a reserva: há equipamentos que já foram levantados.',
            ], 422);
        }

        DB::transaction(function () use ($reservation) {
            foreach ($reservation->rentals as $rental) {
                $rental->restoreStock();
            }

            // Alugueres e devoluções são eliminados em cascata
            $reservation->delete();
        });

        return response()->json([
            'message' => 'Reserva cancelada com sucesso!',
        ], 200);
    }

}
