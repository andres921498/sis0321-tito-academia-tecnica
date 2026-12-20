<?php

namespace App\Http\Controllers;

use App\Services\AcademiaService;
use Illuminate\Contracts\View\View;

class CursoController extends Controller
{
    public function __construct(private readonly AcademiaService $service) {}

    public function index(): View
    {
        return view('gestor.index', [
            'cursos' => $this->service->listarCursos(),
            'alertas' => $this->service->alertas(),
            'resumen' => $this->service->resumen(),
            'estudiantes' => $this->service->listarEstudiantes(),
            'inscripciones' => $this->service->listarInscripciones(),
            'bajas' => $this->service->listarBajas(),
        ]);
    }
}
