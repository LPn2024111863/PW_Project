<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\EquipmentReturn;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;


class EquipmentReturnApiController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        EquipmentReturn::atualizarAtrasados();

        $query = EquipmentReturn::with(['rental.equipment', 'rental.reservation.user']);

        // Clientes veem as suas devoluções, responsáveis as dos seus equipamentos e administradores todas
        if ($user->papel === 'Cliente') {
            $query->whereHas('rental.reservation', fn ($q) => $q->where('users_id_user', $user->id));
        } elseif ($user->papel === 'Responsável') {
            $query->whereHas('rental.equipment', fn ($q) => $q->where('users_id_user', $user->id));
        }

        // Alugueres pendentes ainda não foram levantados, por isso não têm devolução a fazer
        $returns = $query->where('estado', '!=', 'Pendente')
            ->orderBy('data_devolucao', 'desc')
            ->get();

        return response()->json([
            'porDevolver' => $returns->whereIn('estado', ['Ativo', 'Atrasado'])->values(),
            'porConfirmar' => $returns->where('estado', 'Aguarda Confirmação')->values(),
            'devolvidas' => $returns->where('estado', 'Devolvido')->values(),
        ], 200);
    }

    public function devolver(Request $request, $id)
    {
        if ($request->user()->papel !== 'Cliente') {
            return response()->json([
                'message' => 'Apenas clientes podem devolver equipamentos.',
            ], 403);
        }

        $return = EquipmentReturn::with('rental.reservation')->findOrFail($id);

        if ($return->rental->reservation->users_id_user !== $request->user()->id) {
            return response()->json([
                'message' => 'Não tens permissão para devolver este equipamento.',
            ], 403);
        }

        if ($return->estado === 'Pendente') {
            return response()->json([
                'message' => 'Este equipamento ainda não foi levantado. Se já não precisas dele, cancela o aluguer.',
            ], 422);
        }

        if (! $return->podeSerDevolvido()) {
            return response()->json([
                'message' => 'Este equipamento não pode ser devolvido (estado atual: ' . $return->estado . ').',
            ], 422);
        }

        // Pode ser devolvido antes da data de fim, se o cliente já não precisar do equipamento
        $antecipada = now()->lt($return->rental->dataFim);

        // Fica a aguardar que o responsável confirme a receção do equipamento
        $return->estado = 'Aguarda Confirmação';
        $return->data_devolucao = now();
        $return->save();

        return response()->json([
            'message' => $antecipada
                ? 'Devolução antecipada registada! Aguarda confirmação do responsável.'
                : 'Devolução registada! Aguarda confirmação do responsável.',
            'antecipada' => $antecipada,
            'data' => $return->fresh(['rental.equipment']),
        ], 200);
    }

    public function confirmar(Request $request, $id)
    {
        $return = EquipmentReturn::with(['rental.equipment', 'rental.reservation'])->findOrFail($id);
        $user = $request->user();

        $ehResponsavel = $user->papel === 'Responsável' && $return->rental->equipment->users_id_user === $user->id;
        if (! $ehResponsavel && $user->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Não tens permissão para confirmar esta devolução.',
            ], 403);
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
            return response()->json([
                'message' => $erro,
            ], 422);
        }

        return response()->json([
            'message' => 'Devolução confirmada com sucesso!',
            'data' => $return->fresh(['rental.equipment', 'rental.reservation']),
        ], 200);
    }

    public function rejeitar(Request $request, $id)
    {
        $return = EquipmentReturn::with(['rental.equipment'])->findOrFail($id);
        $user = $request->user();

        $ehResponsavel = $user->papel === 'Responsável' && $return->rental->equipment->users_id_user === $user->id;
        if (! $ehResponsavel && $user->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Não tens permissão para rejeitar esta devolução.',
            ], 403);
        }

        if ($return->estado !== 'Aguarda Confirmação') {
            return response()->json([
                'message' => 'Esta devolução não está a aguardar confirmação.',
            ], 422);
        }

        // O equipamento não foi recebido: volta a estar com o cliente
        $return->estado = $return->rental->dataFim->lt(today()) ? 'Atrasado' : 'Ativo';
        $return->data_devolucao = $return->rental->dataFim;
        $return->save();

        return response()->json([
            'message' => 'Devolução rejeitada. O equipamento continua com o cliente.',
            'data' => $return->fresh(['rental.equipment']),
        ], 200);
    }
}
