<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\EquipmentController;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/Contactos', function() {
    return view('contactos');
});

Route::get('/equipamentos', [EquipmentController::class , 'index']);

Route::get('/equipamentos/create', [EquipmentController::class, 'create']);

Route::post('/equipamentos', [EquipmentController::class, 'store']);

Route::get('/equipamentos/{id}', [EquipmentController::class , 'show']);


Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', [EquipmentController::class, 'dashboard'])->name('dashboard');
});

Route::get('/auth/login', function () {
    return view('/auth/login');
});

Route::get('/auth/register', function () {
    return view('/auth/register');
});
