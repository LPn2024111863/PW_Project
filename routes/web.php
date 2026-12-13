<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EquipmentController;
use App\Http\Controllers\RentalController;
use App\Http\Controllers\ReservationController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/Contactos', function() {
    return view('contactos');
});

/*EQUIPAMENTOS*/
Route::get('/equipamentos', [EquipmentController::class, 'index']);




/*AUTENTICAÇÃO, DASHBOARD E GESTÃO DE EQUIPAMENTOS*/
Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [EquipmentController::class, 'dashboard'])->name('dashboard');
    Route::get('/equipamentos/create', [EquipmentController::class, 'create']);
    Route::post('/equipamentos', [EquipmentController::class, 'store']);
    Route::get('/equipamentos/{id}/edit', [EquipmentController::class, 'edit']);
    Route::put('/equipamentos/{id}', [EquipmentController::class, 'update']);
    Route::patch('/equipamentos/{id}/estado', [EquipmentController::class, 'trocarEstado']);
    Route::delete('/equipamentos/{id}/delete', [EquipmentController::class, 'destroy']);

    /*RESERVAS E ALUGUERES (CLIENTES)*/
    Route::get('/equipamentos/{id}/reservar', [RentalController::class, 'create']);
    Route::post('/alugueres', [RentalController::class, 'store']);
    Route::delete('/alugueres/{id}', [RentalController::class, 'destroy']);
    Route::patch('/alugueres/{id}/estado', [RentalController::class, 'updateState']);
    Route::get('/reservas/ativa', [ReservationController::class, 'active']);
    Route::get('/reservas/{id}', [ReservationController::class, 'show'])->whereNumber('id');
    Route::delete('/reservas/{id}', [ReservationController::class, 'destroy']);
});

Route::get('/equipamentos/{id}', [EquipmentController::class, 'show']);

Route::get('/auth/login', function () {
    return view('/auth/login');
});

Route::get('/auth/register', function () {
    return view('/auth/register');
});
