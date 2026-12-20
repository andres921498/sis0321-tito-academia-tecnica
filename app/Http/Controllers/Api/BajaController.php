<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\AcademiaService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class BajaController extends Controller
{
    public function __construct(private readonly AcademiaService $service) {}

    public function index(): JsonResponse
    {
        return response()->json($this->service->listarBajas());
    }

    public function store(Request $request, string $id): JsonResponse
    {
        $data = $request->validate([
            'motivo' => ['required', 'string', 'max:200'],
            'cedula' => ['sometimes', 'nullable', 'string', 'max:20'],
        ]);

        $this->service->darBaja($id, $data['motivo'], $data['cedula'] ?? null);

        return response()->json(null, 204);
    }
}
