<?php

use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});

Route::get('/Contactos', function() {
    return view('contactos');
});

Route::get('/Equipamentos', function() {
    return view('equipamentos');
});

Route::middleware([
    'auth:sanctum',
    config('jetstream.auth_session'),
    'verified',
])->group(function () {
    Route::get('/dashboard', function () {
        return view('dashboard');
    })->name('dashboard');
});

Route::get('/auth/login', function () {
    return view('/auth/login');
});

Route::get('/auth/register', function () {
    return view('/auth/register');
});
