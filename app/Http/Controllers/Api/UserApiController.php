<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class UserApiController extends Controller
{
    public function index(Request $request)
    {
        if ($request->user()->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Apenas administradores podem listar utilizadores.',
            ], 403);
        }

        $users = User::query()
            ->when($request->filled('pesquisa'), function ($query) use ($request) {
                $termo = '%' . $request->pesquisa . '%';
                $query->where(function ($q) use ($termo) {
                    $q->where('name', 'like', $termo)
                        ->orWhere('email', 'like', $termo);
                });
            })
            ->when($request->filled('papel'), function ($query) use ($request) {
                $query->where('papel', $request->papel);
            })
            ->orderBy('id')
            ->get()
            ->makeHidden(['password', 'remember_token']);

        return response()->json($users, 200);
    }

    public function show(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($request->user()->id !== $user->id && $request->user()->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Não tens permissão para ver este utilizador.',
            ], 403);
        }

        return response()->json($user->makeHidden(['password', 'remember_token']), 200);
    }

    public function store(Request $request)
    {
        if ($request->user()->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Apenas administradores podem criar utilizadores.',
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'password' => 'required|string|min:8',
            'papel' => ['required', Rule::in(['Administrador', 'Responsável', 'Cliente'])],
        ]);

        $user = new User();
        $user->name = $validated['name'];
        $user->email = $validated['email'];
        $user->password = Hash::make($validated['password']);
        $user->papel = $validated['papel'];

        $user->save();

        return response()->json([
            'message' => 'Utilizador criado com sucesso!',
            'data' => $user->makeHidden(['password', 'remember_token']),
        ], 201);
    }

    public function update(Request $request, $id)
    {
        $user = User::findOrFail($id);

        if ($request->user()->id !== $user->id && $request->user()->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Não tens permissão para atualizar este utilizador.',
            ], 403);
        }

        $rules = [
            'name' => 'sometimes|required|string|max:255',
            'email' => ['sometimes', 'required', 'email', 'max:255', Rule::unique('users', 'email')->ignore($user->id)],
            'password' => 'sometimes|nullable|string|min:8',
        ];

        // Apenas administradores podem alterar papéis
        if ($request->user()->papel === 'Administrador') {
            $rules['papel'] = ['sometimes', 'required', Rule::in(['Administrador', 'Responsável', 'Cliente'])];
        }

        $validated = $request->validate($rules);

        if (array_key_exists('name', $validated)) {
            $user->name = $validated['name'];
        }
        if (array_key_exists('email', $validated)) {
            $user->email = $validated['email'];
        }
        if (array_key_exists('password', $validated) && ! empty($validated['password'])) {
            $user->password = Hash::make($validated['password']);
        }
        if (array_key_exists('papel', $validated)) {
            $user->papel = $validated['papel'];
        }

        $user->save();

        return response()->json([
            'message' => 'Utilizador atualizado com sucesso!',
            'data' => $user->makeHidden(['password', 'remember_token']),
        ], 200);
    }

    public function destroy(Request $request, $id)
    {
        if ($request->user()->papel !== 'Administrador') {
            return response()->json([
                'message' => 'Apenas administradores podem eliminar utilizadores.',
            ], 403);
        }

        $user = User::findOrFail($id);

        if ($request->user()->id === $user->id) {
            return response()->json([
                'message' => 'Não podes eliminar a tua própria conta.',
            ], 422);
        }

        try {
            $user->delete();

            return response()->json([
                'message' => 'Utilizador eliminado com sucesso!',
            ], 200);
        } catch (QueryException $e) {
            return response()->json([
                'message' => 'Não é possível eliminar: existem registos associados a este utilizador.',
            ], 409);
        }
    }
}
