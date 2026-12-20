<?php

use App\Http\Controllers\CursoController;
use App\Http\Controllers\EstudianteController;
use Illuminate\Support\Facades\Route;

Route::get('/', [CursoController::class, 'index']);
Route::get('/gestor', [CursoController::class, 'index']);
Route::get('/estudiante', [EstudianteController::class, 'index']);

Route::get('/salud', fn () => response()->json([
    'ok' => true,
    'postgres' => \Illuminate\Support\Facades\DB::selectOne('SELECT version() AS v')->v,
]));
