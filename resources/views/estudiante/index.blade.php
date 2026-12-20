@extends('layouts.app')

@section('content')
<div class="card">
    <h2>Vista Estudiante (simulación, sin login)</h2>
    <p class="vacio">Selecciona con qué estudiante quieres actuar. No hay contraseña: es una simulación para demostrar el segundo actor.</p>

    <form method="POST" action="/estudiante/actuar" class="form-row">
        @csrf
        <select name="cedula">
            @foreach ($estudiantes as $opcion)
                <option value="{{ $opcion->cedula }}" {{ session('cedula') === $opcion->cedula ? 'selected' : '' }}>
                    {{ $opcion->cedula }} — {{ $opcion->nombre }}
                </option>
            @endforeach
        </select>
        <button>Actuar como estudiante</button>
    </form>

    @if ($estudiante)
        <p>Actor actual: <strong>{{ $estudiante->cedula }} — {{ $estudiante->nombre }}</strong> ({{ $estudiante->email }})</p>
    @endif
</div>

@if ($estudiante)
<div class="card">
    <h2>Mis inscripciones</h2>
    <table>
        <thead><tr><th>Curso</th><th>Fecha inscripción</th><th>Estado</th><th>Acción</th></tr></thead>
        <tbody>
        @forelse ($misInscripciones as $inscripcion)
            <tr>
                <td>{{ $inscripcion->curso }}</td>
                <td>{{ $inscripcion->fecha_inscripcion }}</td>
                <td class="{{ $inscripcion->dada_de_baja ? 'alerta' : 'ok' }}">
                    {{ $inscripcion->dada_de_baja ? 'DE BAJA' : 'VIGENTE' }}
                </td>
                <td>
                    @if (! $inscripcion->dada_de_baja)
                        <button class="mini peligro" onclick="darBajaComoEstudiante('{{ $inscripcion->id }}')">Darse de baja</button>
                    @else
                        <span class="vacio">{{ $inscripcion->motivo }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="vacio">Aún no tienes inscripciones.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Inscribirme en un curso</h2>
    <input type="hidden" id="mi-cedula" value="{{ $estudiante->cedula }}">
    <div class="form-row">
        <select id="mi-curso-id">
            @forelse ($cursosDisponibles as $curso)
                <option value="{{ $curso->id }}">{{ $curso->nombre }} ({{ $curso->cupos_disponibles }} cupos libres)</option>
            @empty
                <option value="">No hay cursos con cupo disponible</option>
            @endforelse
        </select>
        <button onclick="inscribirme()">Inscribirme</button>
    </div>
</div>

<div class="card">
    <h2>Cursos con cupo disponible</h2>
    <table>
        <thead><tr><th>Curso</th><th>Capacidad</th><th>Ocupadas</th><th>Cupos libres</th><th>Mínimo</th></tr></thead>
        <tbody>
        @forelse ($cursosDisponibles as $curso)
            <tr><td>{{ $curso->nombre }}</td><td>{{ $curso->capacidad }}</td><td>{{ $curso->ocupadas }}</td><td>{{ $curso->cupos_disponibles }}</td><td>{{ $curso->minimo_apertura ?? '—' }}</td></tr>
        @empty
            <tr><td colspan="5" class="vacio">Todos los cursos están llenos.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endif

<div id="msg"></div>
@endsection
