<?php

namespace App\Http\Controllers;

use App\Services\AcademiaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

class EstudianteController extends Controller
{
    public function __construct(private readonly AcademiaService $service) {}

    public function index(Request $request): View
    {
        $estudiantes = $this->service->listarEstudiantes();
        $cedula = $request->query('cedula');

        if (!$cedula || !collect($estudiantes)->contains('cedula', $cedula)) {
            $cedula = $estudiantes[0]->cedula ?? null;
        }

        return view('estudiante.index', [
            'estudiantes' => $estudiantes,
            'cedulaActiva' => $cedula,
            'estudiante' => $cedula ? $this->service->estudiantePorCedula($cedula) : null,
            'misInscripciones' => $cedula ? $this->service->listarInscripciones($cedula) : [],
            'cursosDisponibles' => array_values(array_filter(
                $this->service->listarCursos(),
                fn (object $curso): bool => (int) $curso->cupos_disponibles > 0
            )),
        ]);
    }
}
