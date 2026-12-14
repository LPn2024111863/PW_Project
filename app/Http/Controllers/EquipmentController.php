<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use App\Models\EquipmentReturn;
use App\Models\Rental;
use App\Models\Reservation;
use App\Models\User;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class EquipmentController extends Controller
{
    public function index(Request $request)
    {
        $equipements = Equipment::query()
            ->when($request->filled('nome'), function ($query) use ($request) {
                $query->where('nome', 'like', '%' . $request->nome . '%');
            })
            ->when($request->filled('fabricante'), function ($query) use ($request) {
                $query->where('fabricante', $request->fabricante);
            })
            ->when($request->disponibilidade === 'disponiveis', function ($query) {
                $query->where('disponivel', true)->where('stock', '>', 0);
            })
            ->when($request->disponibilidade === 'indisponiveis', function ($query) {
                $query->where(function ($q) {
                    $q->where('disponivel', false)->orWhere('stock', '<=', 0);
                });
            })
            ->orderBy('nome')
            ->get();

        $fabricantes = Equipment::query()
            ->whereNotNull('fabricante')
            ->where('fabricante', '!=', '')
            ->distinct()
            ->orderBy('fabricante')
            ->pluck('fabricante');

        return view('equipamentos', compact('equipements', 'fabricantes'));
    }

    public function show($id)
    {
        $equipment = Equipment::findOrFail($id);

        return view('show_eq', ['equipement' => $equipment]);
    }

    public function create()
    {
        if (auth()->user()->papel !== 'Responsável') {
            abort(403, 'Apenas responsáveis podem criar equipamentos.');
        }

        return view('create_eq');
    }

    public function store(Request $request)
    {
        if (auth()->user()->papel !== 'Responsável') {
            abort(403);
        }

        $request->validate([
            'nome' => 'required|string|max:45',
            'fabricante' => 'required|string|max:45',
            'descricaoEquipamento' => 'required|string|max:45',
            'stock' => 'required|integer|min:0',
            'imagem' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        $equipement = new Equipment();

        $equipement->nome = $request->nome;
        $equipement->fabricante = $request->fabricante;
        $equipement->descricaoEquipamento = $request->descricaoEquipamento;
        $equipement->stock = $request->stock;
        $equipement->disponivel = $request->has('disponivel') && $request->stock > 0;
        $equipement->users_id_user = auth()->id();

        if ($request->hasFile('imagem')) {
            $equipement->imagem = $request->file('imagem')->store('equipamentos', 'public');
        }

        $equipement->save();

        return redirect('/dashboard')->with('msg', 'Equipamento criado com sucesso!');
    }

    public function trocarEstado($id)
    {
        $equipment = Equipment::findOrFail($id);

        if (auth()->user()->papel !== 'Administrador' && $equipment->users_id_user !== auth()->id()) {
            abort(403, 'Não tens permissão para alterar o estado');
        }

        if (! $equipment->disponivel && $equipment->stock <= 0) {
            return redirect()->back()->with('msg', 'Não é possível tornar disponível um equipamento com stock a 0.');
        }

        $equipment->disponivel = ! $equipment->disponivel;
        $equipment->save();

        return redirect('/equipamentos/' . $equipment->id)->with('msg', 'Estado de disponibilidade trocado com sucesso!');
    }

    public function edit($id)
    {
        $equipment = Equipment::findOrFail($id);

        if (auth()->user()->papel !== 'Responsável' || $equipment->users_id_user !== auth()->id()) {
            abort(403, 'Não tens permissão para editar este equipamento.');
        }

        return view('edit_eq', ['equipement' => $equipment]);
    }

    public function update(Request $request, $id)
    {
        $equipment = Equipment::findOrFail($id);

        if (auth()->user()->papel !== 'Responsável' || $equipment->users_id_user !== auth()->id()) {
            abort(403);
        }

        $request->validate([
            'nome' => 'required|string|max:45',
            'fabricante' => 'required|string|max:45',
            'descricaoEquipamento' => 'required|string|max:45',
            'stock' => 'required|integer|min:0',
            'imagem' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
        ]);

        // O stock é o total de unidades, por isso não pode ficar abaixo das que estão com clientes
        $ocupado = $equipment->stockOcupado();
        if ($request->stock < $ocupado) {
            return redirect()->back()->withInput()
                ->with('msg', 'O stock não pode ser inferior a ' . $ocupado . ', o número de unidades que estão com clientes.');
        }

        $equipment->nome = $request->nome;
        $equipment->fabricante = $request->fabricante;
        $equipment->descricaoEquipamento = $request->descricaoEquipamento;
        $equipment->stock = $request->stock;
        $equipment->disponivel = $request->has('disponivel') && $request->stock > 0;

        if ($request->hasFile('imagem')) {
            if ($equipment->imagem) {
                Storage::disk('public')->delete($equipment->imagem);
            }
            $equipment->imagem = $request->file('imagem')->store('equipamentos', 'public');
        }

        $equipment->save();

        return redirect('/equipamentos/' . $equipment->id)->with('msg', 'Equipamento atualizado com sucesso!');
    }

    public function destroy($id)
    {
        $equipment = Equipment::findOrFail($id);

        if (auth()->user()->papel !== 'Administrador' && $equipment->users_id_user !== auth()->id()) {
            abort(403, 'Não tens permissão para eliminar este equipamento');
        }

        try {
            if ($equipment->imagem) {
                Storage::disk('public')->delete($equipment->imagem);
            }
            $equipment->delete();
            return redirect('/dashboard')->with('msg', 'Equipamento Eliminado!');
        } catch (QueryException $e) {
            return redirect('/dashboard')->with('msg', 'Não é possível eliminar: existem alugueres associados a este equipamento.');
        }
    }

    public function dashboard(Request $request)
    {
        $user = auth()->user();

        EquipmentReturn::atualizarAtrasados();

        if ($user->papel === 'Administrador') {
            $equipments = Equipment::with('user')
                ->when($request->filled('equip_nome'), function ($query) use ($request) {
                    $query->where('nome', 'like', '%' . $request->equip_nome . '%');
                })
                ->when($request->filled('equip_estado'), function ($query) use ($request) {
                    if ($request->equip_estado === 'disponivel') {
                        $query->where('disponivel', true);
                    } elseif ($request->equip_estado === 'indisponivel') {
                        $query->where('disponivel', false);
                    }
                })
                ->paginate(6, ['*'], 'equip_page')
                ->withQueryString();

            $users = User::query()
                ->when($request->filled('user_pesquisa'), function ($query) use ($request) {
                    $termo = '%' . $request->user_pesquisa . '%';
                    $query->where(function ($q) use ($termo) {
                        $q->where('name', 'like', $termo)
                            ->orWhere('email', 'like', $termo);
                    });
                })
                ->when($request->filled('user_papel'), function ($query) use ($request) {
                    $query->where('papel', $request->user_papel);
                })
                ->paginate(10, ['*'], 'users_page')
                ->withQueryString();

            return view('dashboard', [
                'equipments' => $equipments,
                'users' => $users,
                'totalUsers' => User::count(),
                'totalEquipments' => Equipment::count(),
                'availableEquipments' => Equipment::where('disponivel', true)->count(),
            ]);
        }

        if ($user->papel === 'Responsável') {
            $rentals = Rental::whereHas('equipment', fn ($q) => $q->where('users_id_user', $user->id))
                ->with(['equipment', 'reservation.user', 'equipmentReturn'])
                ->orderBy('dataInicio', 'desc')
                ->get()
                ->sortBy(fn ($rental) => $rental->estado() === 'Devolvido' ? 1 : 0)
                ->values();

            return view('dashboard', [
                'equipments' => $user->equipments,
                'rentals' => $rentals,
            ]);
        }

        $activeReservation = Reservation::activeFor($user);

        $previousReservations = $user->reservations()
            ->with(['rentals.equipment', 'rentals.equipmentReturn'])
            ->when($activeReservation, fn ($q) => $q->where('id', '!=', $activeReservation->id))
            ->orderBy('data_reserva', 'desc')
            ->get();

        $devolucoes = EquipmentReturn::with('rental.equipment')
            ->whereHas('rental.reservation', fn ($q) => $q->where('users_id_user', $user->id))
            ->where('estado', '!=', 'Pendente')
            ->orderBy('data_devolucao', 'desc')
            ->get();

        return view('dashboard', [
            'activeReservation' => $activeReservation?->load('rentals'),
            'previousReservations' => $previousReservations,
            'porDevolver' => $devolucoes->whereIn('estado', ['Ativo', 'Atrasado'])->values(),
            'porConfirmar' => $devolucoes->where('estado', 'Aguarda Confirmação')->values(),
            'devolvidas' => $devolucoes->where('estado', 'Devolvido')->values(),
        ]);
    }
}
