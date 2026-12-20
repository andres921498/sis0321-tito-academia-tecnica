<?php

use App\Http\Controllers\Api\BajaController;
use App\Http\Controllers\Api\CursoController;
use App\Http\Controllers\Api\EstudianteController;
use App\Http\Controllers\Api\InscripcionController;
use Illuminate\Support\Facades\Route;

// H1-H8
Route::get('/cursos', [CursoController::class, 'index']);
Route::get('/resumen', [CursoController::class, 'resumen']);
Route::get('/alertas', [CursoController::class, 'alertas']);
Route::post('/cursos', [CursoController::class, 'store']);
Route::patch('/cursos/{id}/minimo', [CursoController::class, 'configurarMinimo']);
Route::post('/inscripciones', [InscripcionController::class, 'store']);
Route::post('/inscripciones/{id}/baja', [BajaController::class, 'store']);

// CRUD de apoyo para las dos vistas
Route::get('/estudiantes', [EstudianteController::class, 'index']);
Route::post('/estudiantes', [EstudianteController::class, 'store']);
Route::patch('/estudiantes/{id}', [EstudianteController::class, 'update']);
Route::delete('/estudiantes/{id}', [EstudianteController::class, 'destroy']);

Route::patch('/cursos/{id}', [CursoController::class, 'update']);
Route::delete('/cursos/{id}', [CursoController::class, 'destroy']);

Route::get('/inscripciones', [InscripcionController::class, 'index']);
Route::get('/bajas', [BajaController::class, 'index']);
