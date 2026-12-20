<?php

use App\Http\Controllers\CursoController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CursoController::class, 'index']);
Route::get('/salud', fn () => response()->json([
    'ok' => true,
    'postgres' => \Illuminate\Support\Facades\DB::selectOne('SELECT version() AS v')->v,
]));
