<?php

namespace App\Http\Controllers;

use App\Services\AcademiaService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class EstudianteController extends Controller
{
    public function __construct(private readonly AcademiaService $service) {}

    public function index(): View
    {
        $estudiantes = $this->service->listarEstudiantes();
        $cedula = session('cedula');

        if (!$cedula || !collect($estudiantes)->contains('cedula', $cedula)) {
            $cedula = $estudiantes[0]->cedula ?? null;
        }

        return view('estudiante.index', [
            'estudiantes' => $estudiantes,
            'estudiante' => $cedula ? $this->service->estudiantePorCedula($cedula) : null,
            'misInscripciones' => $cedula ? $this->service->listarInscripciones($cedula) : [],
            'cursosDisponibles' => array_values(array_filter(
                $this->service->listarCursos(),
                fn (object $curso): bool => (int) $curso->cupos_disponibles > 0
            )),
        ]);
    }

    public function actuar(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'cedula' => ['required', 'string', 'max:20'],
        ]);

        session(['cedula' => $data['cedula']]);

        return redirect('/estudiante');
    }

    public function salir(): RedirectResponse
    {
        session()->forget('cedula');

        return redirect('/');
    }
}
