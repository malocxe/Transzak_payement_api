<?php
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;

Route::get('/', function () {
    return view('welcome');
});


Route::get('/test-log', function () {
    Log::info('Le fichier de log devrait être créé maintenant !');
    return "Log généré";
});
require __DIR__.'/api.php';