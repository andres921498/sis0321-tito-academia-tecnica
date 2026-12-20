<?php

use App\Http\Controllers\CursoController;
use App\Http\Controllers\EstudianteController;
use Illuminate\Support\Facades\Route;

// Actor 1: gestor académico (sin login).
Route::get('/', [CursoController::class, 'index']);
Route::get('/gestor', [CursoController::class, 'index']);

// Actor 2: estudiante. La cédula viaja en la URL (?cedula=1000001); sin sesión ni login.
Route::get('/estudiante', [EstudianteController::class, 'index']);

Route::get('/salud', fn () => response()->json([
    'ok' => true,
    'postgres' => \Illuminate\Support\Facades\DB::selectOne('SELECT version() AS v')->v,
]));
