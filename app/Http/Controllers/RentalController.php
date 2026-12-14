<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\Rental;
use App\Models\Reservation;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class RentalController extends Controller
{
    public function index(){
        $rentals = Rental::all();
        return view('alugueres', ['rentals' => $rentals]);
    }

    public function create($id)
    {
        $this->apenasClientes();

        $equipment = Equipment::findOrFail($id);

        if (! $equipment->disponivel || $equipment->stock <= 0) {
            return redirect('/equipamentos/' . $equipment->id)
                ->with('msg', 'Este equipamento não está disponível para reserva.');
        }

        $reservation = Reservation::activeFor(auth()->user());

        return view('reservar', [
            'equipement' => $equipment,
            'reservation' => $reservation,
        ]);
    }

    public function store(Request $request)
    {
        $this->apenasClientes();

        $request->validate([
            'equipments_id_equipment' => 'required|integer|exists:equipments,id',
            'quantidade' => 'required|integer|min:1',
            'dataInicio' => 'required|date|after_or_equal:today',
            'dataFim' => 'required|date|after:dataInicio',
        ]);

        $erro = DB::transaction(function () use ($request) {
            // Bloqueia a linha do equipamento para evitar duas reservas em simultâneo do mesmo stock
            $equipment = Equipment::lockForUpdate()->findOrFail($request->equipments_id_equipment);

            if (! $equipment->disponivel || $equipment->stock <= 0) {
                return 'Este equipamento não está disponível para reserva.';
            }

            if ($request->quantidade > $equipment->stock) {
                return 'Quantidade indisponível. Stock atual: ' . $equipment->stock . '.';
            }

            $reservation = Reservation::activeFor(auth()->user());

            if (! $reservation) {
                $reservation = new Reservation();
                $reservation->data_reserva = now();
                $reservation->users_id_user = auth()->id();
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

            return null;
        });

        if ($erro) {
            return redirect()->back()->withInput()->with('msg', $erro);
        }

        return redirect('/reservas/ativa')->with('msg', 'Equipamento reservado com sucesso!');
    }

    public function destroy($id)
    {
        $rental = Rental::with(['equipment', 'reservation', 'equipmentReturn'])->findOrFail($id);
        $reservation = $rental->reservation;
        $user = auth()->user();

        // O cliente cancela os seus alugueres e o responsável pode recusar os do seu equipamento
        $ehDono = $user->papel === 'Cliente' && $reservation->users_id_user === $user->id;
        $ehResponsavel = $user->papel === 'Responsável' && $rental->equipment->users_id_user === $user->id;
        if (! $ehDono && ! $ehResponsavel && $user->papel !== 'Administrador') {
            abort(403, 'Não tens permissão para cancelar este aluguer.');
        }

        if ($reservation->concluded) {
            return redirect()->back()->with('msg', 'Não é possível alterar uma reserva concluída.');
        }

        if (! $rental->isCancelable()) {
            return redirect()->back()
                ->with('msg', 'Não é possível cancelar um aluguer cujo equipamento já foi levantado.');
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

        $msg = $reservaEliminada
            ? 'Aluguer cancelado. A reserva ficou vazia e foi eliminada.'
            : 'Aluguer cancelado com sucesso!';

        return redirect()->back()->with('msg', $msg);
    }

    public function updateState(Request $request, $id)
    {
        $rental = Rental::with(['equipment', 'equipmentReturn', 'reservation'])->findOrFail($id);
        $user = auth()->user();

        $ehResponsavel = $user->papel === 'Responsável' && $rental->equipment->users_id_user === $user->id;
        if (! $ehResponsavel && $user->papel !== 'Administrador') {
            abort(403, 'Não tens permissão para alterar o estado deste aluguer.');
        }

        $request->validate([
            'estado' => 'required|in:' . implode(',', EquipmentReturn::ESTADOS),
        ]);

        $antigo = $rental->estado();
        $novo = $request->estado;

        if ($antigo === $novo) {
            return redirect('/dashboard');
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
            return redirect('/dashboard')->with('msg', $erro);
        }

        return redirect('/dashboard')->with('msg', 'Estado do aluguer atualizado para "' . $novo . '".');
    }


}
