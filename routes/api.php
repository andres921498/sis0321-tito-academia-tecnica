<?php

use App\Http\Controllers\Api\BajaController;
use App\Http\Controllers\Api\CursoController;
use App\Http\Controllers\Api\InscripcionController;
use Illuminate\Support\Facades\Route;

Route::get('/cursos', [CursoController::class, 'index']);
Route::get('/resumen', [CursoController::class, 'resumen']);
Route::get('/alertas', [CursoController::class, 'alertas']);
Route::post('/cursos', [CursoController::class, 'store']);
Route::patch('/cursos/{id}/minimo', [CursoController::class, 'configurarMinimo']);
Route::post('/inscripciones', [InscripcionController::class, 'store']);
Route::post('/inscripciones/{id}/baja', [BajaController::class, 'store']);
