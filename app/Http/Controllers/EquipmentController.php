<?php

namespace App\Http\Controllers;

use App\Models\Equipment;
use Illuminate\Http\Request;

class EquipmentController extends Controller
{
    public function index(){
        $equipements = Equipment::all();
        return view('equipamentos', ['equipements' => $equipements]);
    }

    public function show($id){
        $equipment = Equipment::findOrFail($id);

        return view('show_eq', ['equipement' => $equipment]);
    }

    public function create()
    {
        if (! in_array(auth()->user()->papel, ['Responsável', 'Administrador'])) {
            abort(403, 'Apenas responsáveis ou administradores podem criar equipamentos.');
        }

        return view('create_eq');
    }

    public function store(Request $request){
        if (! in_array(auth()->user()->papel, ['Responsável', 'Administrador'])) {
            abort(403);
        }

        $request->validate([
            'nome' => 'required|string|max:45',
            'fabricante' => 'required|string|max:45',
            'descricaoEquipamento' => 'required|string|max:45',
            'stock' => 'required|integer|min:0',
        ]);

        $equipement = new Equipment();

        $equipement->nome = $request->nome;
        $equipement->fabricante = $request->fabricante;
        $equipement->descricaoEquipamento = $request->descricaoEquipamento;
        $equipement->stock = $request->stock;
        $equipement->disponivel = $request->has('disponivel') && $request->stock > 0;
        $equipement-> users_id_user = auth()->id();

        $equipement->save();

        return redirect('/dashboard')->with('msg', 'Evento cadastrado com sucesso!');
    }

    public function dashboard(){
        $user = auth()->user();
        $equipments = $user-> papel === "Responsável" ? $user -> equipments  : Equipment::all();

        return view('dashboard', [
            'equipments' => $equipments,
        ]);
    }
}
