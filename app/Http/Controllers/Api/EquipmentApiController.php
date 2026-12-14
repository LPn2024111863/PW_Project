<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Equipment;
use Illuminate\Http\Request;

class EquipmentApiController extends Controller
{
    public function index()
    {
        $equipments = Equipment::all();
        return response()->json($equipments, 200);
    }

    public function show($id)
    {
        $equipment = Equipment::findOrFail($id);
        return response()->json($equipment, 200);
    }

    public function store(Request $request)
    {
        if ($request->user()->papel !== 'Responsável') {
            return response()->json([
                'message' => 'Apenas responsáveis podem criar equipamentos.',
            ], 403);
        }

        $validated = $request->validate([
            'nome' => 'required|string|max:45',
            'fabricante' => 'required|string|max:45',
            'descricaoEquipamento' => 'required|string|max:45',
            'stock' => 'required|integer|min:0',
            'disponivel' => 'sometimes|boolean',
        ]);

        $equipment = new Equipment();
        $equipment->nome = $validated['nome'];
        $equipment->fabricante = $validated['fabricante'];
        $equipment->descricaoEquipamento = $validated['descricaoEquipamento'];
        $equipment->stock = $validated['stock'];
        $equipment->disponivel = $request->boolean('disponivel') && $validated['stock'] > 0;
        $equipment->users_id_user = $request->user()->id;

        $equipment->save();

        return response()->json([
            'message' => 'Equipamento criado com sucesso!',
            'data' => $equipment,
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $equipment = Equipment::findOrFail($id);

        if ($request->user()->papel !== 'Responsável' || $equipment->users_id_user !== $request->user()->id) {
            return response()->json([
                'message' => 'Apenas o responsável proprietário pode atualizar este equipamento.',
            ], 403);
        }

        $validated = $request->validate([
            'nome' => 'sometimes|required|string|max:45',
            'fabricante' => 'sometimes|required|string|max:45',
            'descricaoEquipamento' => 'sometimes|required|string|max:45',
            'stock' => 'sometimes|required|integer|min:0',
            'disponivel' => 'sometimes|boolean',
        ]);

        if (array_key_exists('nome', $validated)) {
            $equipment->nome = $validated['nome'];
        }
        if (array_key_exists('fabricante', $validated)) {
            $equipment->fabricante = $validated['fabricante'];
        }
        if (array_key_exists('descricaoEquipamento', $validated)) {
            $equipment->descricaoEquipamento = $validated['descricaoEquipamento'];
        }
        if (array_key_exists('stock', $validated)) {
            // O stock é o total de unidades, por isso não pode ficar abaixo das que estão com clientes
            $ocupado = $equipment->stockOcupado();
            if ($validated['stock'] < $ocupado) {
                return response()->json([
                    'message' => 'O stock não pode ser inferior a ' . $ocupado . ', o número de unidades que estão com clientes.',
                ], 422);
            }
            $equipment->stock = $validated['stock'];
        }

        $disponivelBase = $request->has('disponivel')
            ? $request->boolean('disponivel')
            : (bool) $equipment->disponivel;

        $equipment->disponivel = $disponivelBase && $equipment->stock > 0;
        $equipment->save();

        return response()->json([
            'message' => 'Equipamento atualizado com sucesso!',
            'data' => $equipment,
        ], 200);
    }

    public function trocarEstado(Request $request, $id)
    {
        $equipment = Equipment::findOrFail($id);

        if ($request->user()->papel !== 'Administrador' && $equipment->users_id_user !== $request->user()->id) {
            return response()->json([
                'message' => 'Não tens permissão para alterar o estado',
            ], 403);
        }

        if (! $equipment->disponivel && $equipment->stock <= 0) {
            return response()->json([
                'message' => 'Não é possível tornar disponível um equipamento com stock a 0.',
            ], 422);
        }

        $equipment->disponivel = ! $equipment->disponivel;
        $equipment->save();

        return response()->json([
            'message' => 'Estado de disponibilidade trocado com sucesso!',
            'data' => $equipment,
        ], 200);
    }

    public function destroy(Request $request, $id)
    {
        $equipment = Equipment::findOrFail($id);

        if ($request->user()->papel !== 'Administrador' && $equipment->users_id_user !== $request->user()->id) {
            return response()->json([
                'message' => 'Apenas administradores podem eliminar equipamentos.',
            ], 403);
        }

        $equipment->delete();

        return response()->json([
            'message' => 'Equipamento eliminado com sucesso!',
        ], 200);
    }
}
