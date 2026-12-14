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
            'confirmado' => 'sometimes|boolean',
        ]);

        $resultado = DB::transaction(function () use ($request) {
            // Bloqueia a linha do equipamento para evitar duas reservas em simultâneo do mesmo stock
            $equipment = Equipment::lockForUpdate()->findOrFail($request->equipments_id_equipment);

            if (! $equipment->disponivel || $equipment->stock <= 0) {
                return ['erro' => 'Este equipamento não está disponível para reserva.'];
            }

            // Unidades livres no dia mais ocupado do período pedido
            $disponivel = $equipment->stockDisponivelEntre($request->dataInicio, $request->dataFim);

            if ($disponivel <= 0) {
                return ['erro' => 'Este equipamento já está todo reservado nesse período. Escolhe outras datas.'];
            }

            if ($request->quantidade > $disponivel) {
                return ['erro' => 'Só há ' . $disponivel . ' unidade(s) disponível(is) nesse período.'];
            }

            // Se já há reservas nesse período, o cliente tem de confirmar depois de ver o stock que sobra
            if ($equipment->alugueresNoPeriodo($request->dataInicio, $request->dataFim)->isNotEmpty()
                && ! $request->boolean('confirmado')) {
                return ['confirmar' => [
                    'equipments_id_equipment' => $equipment->id,
                    'nome' => $equipment->nome,
                    'quantidade' => $request->quantidade,
                    'dataInicio' => $request->dataInicio,
                    'dataFim' => $request->dataFim,
                    'disponivel' => $disponivel,
                    'total' => $equipment->stock,
                ]];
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

            return [];
        });

        if (isset($resultado['erro'])) {
            return redirect()->back()->withInput()->with('msg', $resultado['erro']);
        }

        if (isset($resultado['confirmar'])) {
            return redirect()->back()->withInput()->with('confirmacao', $resultado['confirmar']);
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
            // O equipamento ainda não foi levantado, por isso não há stock a repor: o período fica livre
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
            // O equipamento só fica ocupado quando é levantado, por isso tem de haver unidades livres agora
            $passaAOcupar = ! in_array($antigo, EquipmentReturn::ESTADOS_OCUPADO)
                && in_array($novo, EquipmentReturn::ESTADOS_OCUPADO);

            if ($passaAOcupar) {
                $equipment = Equipment::lockForUpdate()->findOrFail($rental->equipments_id_equipment);
                $livres = $equipment->stockDisponivelAgora();

                if ($rental->quantidade > $livres) {
                    return 'Só há ' . $livres . ' unidade(s) livre(s) neste momento. As restantes ainda não foram devolvidas.';
                }
            }

            $return = $rental->equipmentReturn ?? new EquipmentReturn();
            $return->rentals_id_rental = $rental->id;
            $return->data_devolucao = $return->data_devolucao ?? $rental->dataFim;

            if ($novo === 'Devolvido') {
                // O equipamento voltou: regista a data real de devolução
                $return->data_devolucao = now();
            } elseif ($antigo === 'Devolvido') {
                // Devolução anulada: o equipamento volta a estar fora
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
