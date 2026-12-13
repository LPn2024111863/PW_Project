<?php

use Illuminate\Foundation\Inspiring;
use App\Models\Rental;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Marca como Atrasado os alugueres ativos cuja data de fim já passou
Artisan::command('alugueres:atrasados', function () {
    $n = Rental::marcarAtrasados();
    $this->info($n . ' aluguer(es) marcado(s) como Atrasado.');
})->purpose('Marca como Atrasado os alugueres ativos cuja data de fim já passou');

Schedule::command('alugueres:atrasados')->hourly();
