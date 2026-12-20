<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AcademiaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class EstudianteController extends Controller
{
    public function __construct(private readonly AcademiaService $service) {}

    public function index(): JsonResponse
    {
        return response()->json($this->service->listarEstudiantes());
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'cedula' => ['required', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
        ]);

        $id = $this->service->crearEstudiante($data['cedula'], $data['nombre'], $data['email']);

        return response()->json(['message' => 'Estudiante creado.', 'id' => $id], 201);
    }

    public function update(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'cedula' => ['required', 'string', 'max:20'],
            'nombre' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150'],
        ]);

        $this->service->actualizarEstudiante($id, $data['cedula'], $data['nombre'], $data['email']);

        return response()->json(['message' => 'Estudiante actualizado.']);
    }

    public function destroy(string $id): JsonResponse
    {
        $this->service->eliminarEstudiante($id);

        return response()->json(['message' => 'Estudiante eliminado.']);
    }
}
