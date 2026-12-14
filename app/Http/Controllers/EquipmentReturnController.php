<?php

namespace App\Http\Controllers;

use App\Models\EquipmentReturn;
use Illuminate\Support\Facades\DB;


class EquipmentReturnController extends Controller
{
    public function devolver($id)
    {
        $this->apenasClientes();

        $return = EquipmentReturn::with('rental.reservation')->findOrFail($id);

        if ($return->rental->reservation->users_id_user !== auth()->id()) {
            abort(403, 'Não tens permissão para devolver este equipamento.');
        }

        if ($return->estado === 'Pendente') {
            return redirect()->back()
                ->with('msg', 'Este equipamento ainda não foi levantado. Se já não precisas dele, cancela o aluguer.');
        }

        if (! $return->podeSerDevolvido()) {
            return redirect()->back()
                ->with('msg', 'Este equipamento não pode ser devolvido (estado atual: ' . $return->estado . ').');
        }

        // Pode ser devolvido antes da data de fim, se o cliente já não precisar do equipamento
        $antecipada = now()->lt($return->rental->dataFim);

        // Fica a aguardar que o responsável confirme a receção do equipamento
        $return->estado = 'Aguarda Confirmação';
        $return->data_devolucao = now();
        $return->save();

        $msg = $antecipada
            ? 'Devolução antecipada registada! Aguarda confirmação do responsável.'
            : 'Devolução registada! Aguarda confirmação do responsável.';

        return redirect()->back()->with('msg', $msg);
    }

    public function confirmar($id)
    {
        $return = EquipmentReturn::with(['rental.equipment', 'rental.reservation'])->findOrFail($id);
        $user = auth()->user();

        $ehResponsavel = $user->papel === 'Responsável' && $return->rental->equipment->users_id_user === $user->id;
        if (! $ehResponsavel && $user->papel !== 'Administrador') {
            abort(403, 'Não tens permissão para confirmar esta devolução.');
        }

        $erro = DB::transaction(function () use ($id) {
            // Bloqueia a devolução para o stock não ser reposto duas vezes
            $return = EquipmentReturn::with(['rental.reservation'])->lockForUpdate()->findOrFail($id);

            if ($return->estado !== 'Aguarda Confirmação') {
                return 'Esta devolução não está a aguardar confirmação.';
            }

            // O equipamento voltou: repõe o stock
            $return->rental->restoreStock();

            $return->estado = 'Devolvido';
            $return->save();

            // Se todos os alugueres foram devolvidos, a reserva fica concluída
            $return->rental->reservation->refreshConcluded();

            return null;
        });

        if ($erro) {
            return redirect()->back()->with('msg', $erro);
        }

        return redirect()->back()->with('msg', 'Devolução confirmada com sucesso!');
    }

    public function rejeitar($id)
    {
        $return = EquipmentReturn::with(['rental.equipment'])->findOrFail($id);
        $user = auth()->user();

        $ehResponsavel = $user->papel === 'Responsável' && $return->rental->equipment->users_id_user === $user->id;
        if (! $ehResponsavel && $user->papel !== 'Administrador') {
            abort(403, 'Não tens permissão para rejeitar esta devolução.');
        }

        if ($return->estado !== 'Aguarda Confirmação') {
            return redirect()->back()->with('msg', 'Esta devolução não está a aguardar confirmação.');
        }

        // O equipamento não foi recebido: volta a estar com o cliente
        $return->estado = $return->rental->dataFim->lt(today()) ? 'Atrasado' : 'Ativo';
        $return->data_devolucao = $return->rental->dataFim;
        $return->save();

        return redirect()->back()->with('msg', 'Devolução rejeitada. O equipamento continua com o cliente.');
    }
}
