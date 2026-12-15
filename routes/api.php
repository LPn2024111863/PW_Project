<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\EquipmentApiController;
use App\Http\Controllers\Api\EquipmentReturnApiController;
use App\Http\Controllers\Api\ReservationApiController;
use App\Http\Controllers\Api\RentalApiController;
use App\Http\Controllers\Api\UserApiController;
use App\Http\Controllers\RentalController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*AUTENTICAÇÃO*/

Route::post('/login', [AuthApiController::class, 'login']);

Route::post('/logout', [AuthApiController::class, 'logout'])->middleware('auth:sanctum');

/*EQUIPAMENTOS*/

Route::get('/equipamentos', [EquipmentApiController::class, 'index']);
Route::get('/equipamentos/{id}', [EquipmentApiController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/equipamentos', [EquipmentApiController::class, 'store']);
    Route::put('/equipamentos/{id}', [EquipmentApiController::class, 'update']);
    Route::patch('/equipamentos/{id}/estado', [EquipmentApiController::class, 'trocarEstado']);
    Route::delete('/equipamentos/{id}', [EquipmentApiController::class, 'destroy']);

    Route::get('/reservas', [ReservationApiController::class, 'index']);
    Route::get('/reservas/ativa', [ReservationApiController::class, 'active']);
    Route::get('/reservas/{id}', [ReservationApiController::class, 'show'])->whereNumber('id');
    Route::delete('/reservas/{id}', [ReservationApiController::class, 'destroy']);

    Route::get('/equipamentos/{id}/reservar', [RentalApiController::class, 'create'])->whereNumber('id');
    Route::post('/alugueres', [RentalApiController::class, 'store']);
    Route::delete('/alugueres/{id}', [RentalApiController::class, 'destroy'])->whereNumber('id');
    Route::patch('/alugueres/{id}/estado', [RentalApiController::class, 'updateState'])->whereNumber('id');

    /*DEVOLUÇÕES*/
    Route::get('/devolucoes', [EquipmentReturnApiController::class, 'index']);
    Route::patch('/devolucoes/{id}/devolver', [EquipmentReturnApiController::class, 'devolver'])->whereNumber('id');
    Route::patch('/devolucoes/{id}/confirmar', [EquipmentReturnApiController::class, 'confirmar'])->whereNumber('id');
    Route::patch('/devolucoes/{id}/rejeitar', [EquipmentReturnApiController::class, 'rejeitar'])->whereNumber('id');

    /*UTILIZADORES*/
    Route::get('/utilizadores', [UserApiController::class, 'index']);
    Route::get('/utilizadores/{id}', [UserApiController::class, 'show'])->whereNumber('id');
    Route::post('/utilizadores', [UserApiController::class, 'store']);
    Route::put('/utilizadores/{id}', [UserApiController::class, 'update'])->whereNumber('id');
    Route::delete('/utilizadores/{id}', [UserApiController::class, 'destroy'])->whereNumber('id');
});


