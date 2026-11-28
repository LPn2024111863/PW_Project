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
