<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\Rental;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class RentalApiController extends Controller
{
    public function create(Request $request,$id)
    {
        if ($request->user()->papel !== 'Cliente') {
            return response()->json([
                'message' => 'Apenas clientes podem ter reservas ativas.',
            ], 403);
        }
        $equipment = Equipment::findOrFail($id);

        if (! $equipment->disponivel || $equipment->stock <= 0) {
            return response()->json([
                'message' => 'Este equipamento não está disponível para reserva.',
            ], 422);

        }

        $reservation = Reservation::activeFor(auth()->user());

        return response()->json([
                'equipement' => $equipment,
                'reservation' => $reservation,
                ]);
    }


    public function store(Request $request)
    {
        if ($request->user()->papel !== 'Cliente') {
            return response()->json([
                'message' => 'Apenas clientes podem reservar equipamentos.',
            ], 403);
        }

        $request->validate([
            'equipments_id_equipment' => 'required|integer|exists:equipments,id',
            'quantidade' => 'required|integer|min:1',
            'dataInicio' => 'required|date|after_or_equal:today',
            'dataFim' => 'required|date|after:dataInicio',
        ]);

        $user = $request->user();

        $resultado = DB::transaction(function () use ($request, $user) {
            // Bloqueia a linha do equipamento para evitar duas reservas em simultâneo do mesmo stock
            $equipment = Equipment::lockForUpdate()->findOrFail($request->equipments_id_equipment);

            if (! $equipment->disponivel || $equipment->stock <= 0) {
                return ['erro' => 'Este equipamento não está disponível para reserva.'];
            }

            if ($request->quantidade > $equipment->stock) {
                return ['erro' => 'Quantidade indisponível. Stock atual: ' . $equipment->stock . '.'];
            }

            $reservation = Reservation::activeFor($user);

            if (! $reservation) {
                $reservation = new Reservation();
                $reservation->data_reserva = now();
                $reservation->users_id_user = $user->id;
                $reservation->concluded = false;
                $reservation->save();
            }

            $rental = new Rental();
            $rental->quantidade = $request->quantidade;
            $rental->dataInicio = $request->dataInicio;
            $rental->dataFim = $request->dataFim;
            $rental->reservations_id_reservation = $reservation->id;
            $rental->equipments_id_equipment = $equipment->id;
            $rental->save();

            // Registo de devolução prevista (estado Pendente até o equipamento ser levantado)
            $return = new EquipmentReturn();
            $return->data_devolucao = $request->dataFim;
            $return->estado = 'Pendente';
            $return->rentals_id_rental = $rental->id;
            $return->save();

            $equipment->stock -= $request->quantidade;
            if ($equipment->stock <= 0) {
                $equipment->disponivel = false;
            }
            $equipment->save();

            return ['rental' => $rental];
        });

        if (isset($resultado['erro'])) {
            return response()->json([
                'message' => $resultado['erro'],
            ], 422);
        }

        return response()->json([
            'message' => 'Equipamento reservado com sucesso!',
            'data'    => $resultado['rental']->load(['equipment', 'equipmentReturn', 'reservation']),
        ], 201);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->papel !== 'Cliente') {
            return response()->json([
                'message' => 'Apenas clientes podem cancelar alugueres.',
            ], 403);
        }

        $rental = Rental::with(['reservation', 'equipmentReturn'])->findOrFail($id);
        $reservation = $rental->reservation;

        if ($reservation->users_id_user !== $request->user()->id) {
            return response()->json([
                'message' => 'Não tens permissão para cancelar este aluguer.',
            ], 403);
        }

        if ($reservation->concluded) {
            return response()->json([
                'message' => 'Não é possível alterar uma reserva concluída.',
            ], 422);
        }

        if (! $rental->isCancelable()) {
            return response()->json([
                'message' => 'Não é possível cancelar um aluguer cujo equipamento já foi levantado.',
            ], 422);
        }

        $reservaEliminada = DB::transaction(function () use ($rental, $reservation) {
            $rental->restoreStock();
            $rental->delete(); // a devolução associada é eliminada em cascata

            if ($reservation->rentals()->count() === 0) {
                $reservation->delete();
                return true;
            }

            // Os alugueres que restam podem já estar todos devolvidos
            $reservation->refreshConcluded();

            return false;
        });

        return response()->json([
            'message' => $reservaEliminada
                ? 'Aluguer cancelado. A reserva ficou vazia e foi eliminada.'
                : 'Aluguer cancelado com sucesso!',
            'reservaEliminada' => $reservaEliminada,
        ], 200);
    }

    public function updateState(Request $request, $id)
    {
        $rental = Rental::with(['equipment', 'equipmentReturn', 'reservation'])->findOrFail($id);
        $user = $request->user();

        $ehResponsavel = $user->papel === 'Responsável' && $rental->equipment->users_id_user === $user->id;
        if (! $ehResponsavel && $user->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Não tens permissão para alterar o estado deste aluguer.',
            ], 403);
        }

        $request->validate([
            'estado' => 'required|in:' . implode(',', EquipmentReturn::ESTADOS),
        ]);

        $antigo = $rental->estado();
        $novo = $request->estado;

        if ($antigo === $novo) {
            return response()->json([
                'message' => 'O aluguer já está no estado "' . $novo . '".',
                'data'    => $rental,
            ], 200);
        }

        $erro = DB::transaction(function () use ($rental, $antigo, $novo) {
            $return = $rental->equipmentReturn ?? new EquipmentReturn();
            $return->rentals_id_rental = $rental->id;
            $return->data_devolucao = $return->data_devolucao ?? $rental->dataFim;

            if ($novo === 'Devolvido') {
                // O equipamento voltou: repõe o stock e regista a data real de devolução
                $rental->restoreStock();
                $return->data_devolucao = now();
            } elseif ($antigo === 'Devolvido') {
                // Devolução anulada: o equipamento volta a estar fora
                if (! $rental->takeStock()) {
                    return 'Não há stock suficiente para anular a devolução deste aluguer.';
                }
                $return->data_devolucao = $rental->dataFim;
            }

            $return->estado = $novo;
            $return->save();

            $rental->reservation->refreshConcluded();

            return null;
        });

        if ($erro) {
            return response()->json([
                'message' => $erro,
            ], 422);
        }

        return response()->json([
            'message' => 'Estado do aluguer atualizado para "' . $novo . '".',
            'data'    => $rental->fresh(['equipment', 'equipmentReturn', 'reservation']),
        ], 200);
    }
}
