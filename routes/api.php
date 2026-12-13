<?php

use App\Http\Controllers\Api\AuthApiController;
use App\Http\Controllers\Api\EquipmentApiController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/user', function (Request $request) {
    return $request->user();
})->middleware('auth:sanctum');

/*AUTENTICAÇÃO*/

Route::post('/login', [AuthApiController::class, 'login']);

Route::post('/logout', [AuthApiController::class, 'logout'])->middleware('auth:sanctum');

/*EQUIPAMENTOS*/

Route::get('/equipamentos', [EquipmentApiController::class, 'index']);
Route::get('/equipamentos/{id}', [EquipmentApiController::class, 'show']);

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthApiController::class, 'logout']);
    Route::post('/equipamentos', [EquipmentApiController::class, 'store']);
    Route::put('/equipamentos/{id}', [EquipmentApiController::class, 'update']);
    Route::patch('/equipamentos/{id}/estado', [EquipmentApiController::class, 'trocarEstado']);
    Route::delete('/equipamentos/{id}', [EquipmentApiController::class, 'destroy']);
});


