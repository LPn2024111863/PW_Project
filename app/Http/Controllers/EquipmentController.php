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

    public function show($id){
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
        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'fabricante' => 'required|string|max:255',
            'descricaoEquipamento' => 'required|string',
            'imagem' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'stock' => 'required|integer|min:0',
            'disponivel' => 'nullable|boolean',
        ]);

        if ($request->hasFile('imagem')) {
            // Guarda em storage/app/public/equipamentos/... e devolve o caminho relativo
            $validated['imagem'] = $request->file('imagem')->store('equipamentos', 'public');
        }

        $validated['disponivel'] = $request->boolean('disponivel');

        Equipment::create($validated);

        return redirect('/equipamentos')->with('success', 'Equipamento criado com sucesso.');
    }

    public function trocarEstado($id){
        $equipment = Equipment::findOrFail($id);

        if (auth()->user()->papel !== 'Administrador' && $equipment->users_id_user !== auth()->id()) {
            abort(403, 'Não tens permissão para alterar o estado');
        }

        if (! $equipment->disponivel && $equipment->stock <= 0) {
            return redirect()->back()->with('msg', 'Não é possível tornar disponível um equipamento com stock a 0.');
        }

        $equipment->disponivel = ! $equipment->disponivel;
        $equipment->save();

        return redirect('/equipamentos/' .  $equipment->id)->with('msg', 'Estado de disponibilidade trocado com sucesso!');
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
        $equipement = Equipment::findOrFail($id);

        $validated = $request->validate([
            'nome' => 'required|string|max:255',
            'fabricante' => 'required|string|max:255',
            'descricaoEquipamento' => 'required|string',
            'imagem' => 'nullable|image|mimes:jpg,jpeg,png,webp|max:2048',
            'stock' => 'required|integer|min:0',
            'disponivel' => 'nullable|boolean',
        ]);

        if ($request->hasFile('imagem')) {
            if ($equipement->imagem) {
                Storage::disk('public')->delete($equipement->imagem);
            }

            $validated['imagem'] = $request->file('imagem')->store('equipamentos', 'public');
        } else {
            unset($validated['imagem']);
        }

        $validated['disponivel'] = $request->boolean('disponivel');

        $equipement->update($validated);

        return redirect('/equipamentos/' . $equipement->id)->with('success', 'Equipamento atualizado com sucesso.');
    }

    public function destroy($id){
        $equipment = Equipment::findOrFail($id);

        if (auth()->user()->papel !== 'Administrador' && $equipment->users_id_user !== auth()->id()) {
            abort(403, 'Não tens permissão para eliminar este equipamento');
        }

        if ($equipment->imagem) {
            Storage::disk('public')->delete($equipment->imagem);
        }

        try {
            $equipment->delete();
            return redirect('/dashboard')->with('msg', 'Equipamento Eliminado!');
        } catch (QueryException $e) {
            return redirect('/dashboard')->with('msg', 'Não é possível eliminar: existem alugueres associados a este equipamento.');
        }
    }

    public function dashboard(){
        $user = auth()->user();

        EquipmentReturn::atualizarAtrasados();

        if ($user->papel === 'Administrador') {
            return view('dashboard', [
                'equipments' => Equipment::with('user')->get(),
                'users' => User::all(),
                'totalUsers' => User::count(),
                'totalEquipments' => Equipment::count(),
                'availableEquipments' => Equipment::where('disponivel', true)->count(),
            ]);
        }

        if ($user->papel === 'Responsável') {
            // Alugueres dos equipamentos deste responsável (os ainda não devolvidos primeiro)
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

        // Cliente: reserva ativa + reservas anteriores
        $activeReservation = Reservation::activeFor($user);

        $previousReservations = $user->reservations()
            ->with(['rentals.equipment', 'rentals.equipmentReturn'])
            ->when($activeReservation, fn ($q) => $q->where('id', '!=', $activeReservation->id))
            ->orderBy('data_reserva', 'desc')
            ->get();

        // Devoluções do cliente (os pendentes ainda não foram levantados, por isso não entram)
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
