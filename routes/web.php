<?php

use App\Http\Controllers\CursoController;
use App\Http\Controllers\EstudianteController;
use Illuminate\Support\Facades\Route;

// Actor 1: gestor académico (sin login; vista de administración).
Route::get('/', [CursoController::class, 'index']);
Route::get('/gestor', [CursoController::class, 'index']);

// Actor 2: estudiante (simulación con sesión, sin contraseña).
Route::get('/estudiante', [EstudianteController::class, 'index']);
Route::post('/estudiante/actuar', [EstudianteController::class, 'actuar']);
Route::get('/estudiante/salir', [EstudianteController::class, 'salir']);

Route::get('/salud', fn () => response()->json([
    'ok' => true,
    'postgres' => \Illuminate\Support\Facades\DB::selectOne('SELECT version() AS v')->v,
]));
