<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AcademiaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class InscripcionController extends Controller
{
    public function __construct(private readonly AcademiaService $service) {}

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'curso_id' => ['required', 'string'],
            'estudiante_cedula' => ['required', 'string', 'max:20'],
        ]);

        $this->service->inscribir($data['curso_id'], $data['estudiante_cedula']);

        return response()->json(['message' => 'Inscripción registrada.'], 201);
    }
}
