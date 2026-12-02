<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EquipmentController;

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
});

Route::get('/equipamentos/{id}', [EquipmentController::class, 'show']);

Route::get('/auth/login', function () {
    return view('/auth/login');
});

Route::get('/auth/register', function () {
    return view('/auth/register');
});
