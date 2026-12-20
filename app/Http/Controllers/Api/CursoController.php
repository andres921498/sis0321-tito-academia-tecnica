<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AcademiaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class CursoController extends Controller
{
    public function __construct(private readonly AcademiaService $service) {}

    public function index(): JsonResponse
    {
        return response()->json($this->service->listarCursos());
    }

    public function resumen(): JsonResponse
    {
        return response()->json($this->service->resumen());
    }

    public function alertas(): JsonResponse
    {
        return response()->json($this->service->alertas());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'nombre' => ['required', 'string', 'max:150'],
            'capacidad' => ['required', 'integer', 'min:1'],
            'minimo_apertura' => ['nullable', 'integer', 'min:0'],
        ]);

        $this->service->crearCurso(
            $data['nombre'],
            (int) $data['capacidad'],
            isset($data['minimo_apertura']) ? (int) $data['minimo_apertura'] : null
        );

        return response()->json(['message' => 'Curso creado.'], 201);
    }

    public function configurarMinimo(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'minimo_apertura' => ['nullable', 'integer', 'min:0'],
        ]);

        $this->service->configurarMinimo(
            $id,
            array_key_exists('minimo_apertura', $data) && $data['minimo_apertura'] !== null
                ? (int) $data['minimo_apertura']
                : null
        );

        return response()->json(['message' => 'Mínimo configurado.']);
    }
}
