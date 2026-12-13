<?php

namespace App\Http\Controllers;

abstract class Controller
{
    public function apenasClientes(): void
    {
        if (auth()->user()->papel !== 'Cliente') {
            abort(403, 'Apenas clientes têm reservas.');
        }
    }

}
