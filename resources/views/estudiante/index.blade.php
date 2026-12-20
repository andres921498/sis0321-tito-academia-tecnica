@extends('layouts.app')

@section('content')
<div class="card">
    <h2>Vista Estudiante</h2>
    <p class="nota">Simulación sin contraseña: elige con qué cédula quieres actuar. Las bajas las registra únicamente el gestor académico.</p>
    <form method="GET" action="/estudiante" class="form-row">
        <select name="cedula" onchange="this.form.submit()" style="min-width:260px">
            @foreach ($estudiantes as $opcion)
                <option value="{{ $opcion->cedula }}" {{ $opcion->cedula === $cedulaActiva ? 'selected' : '' }}>
                    {{ $opcion->cedula }} — {{ $opcion->nombre }}
                </option>
            @endforeach
        </select>
        <button class="primario">Cambiar estudiante</button>
    </form>
    @if ($estudiante)
        <p style="margin-bottom:0">Actor actual: <strong>{{ $estudiante->cedula }} — {{ $estudiante->nombre }}</strong> · {{ $estudiante->email }}</p>
    @endif
</div>

@if ($estudiante)
<input type="hidden" id="cedula-activa" value="{{ $estudiante->cedula }}">

<div class="card">
    <h2>Mis inscripciones</h2>
    <table>
        <thead><tr><th>Curso</th><th>Fecha inscripción</th><th>Estado</th></tr></thead>
        <tbody id="mis-inscripciones-body"></tbody>
    </table>
</div>

<div class="card">
    <h2>Inscribirme en un curso</h2>
    <div class="form-row">
        <select id="mi-curso-id" style="min-width:300px"></select>
        <button class="primario" onclick="inscribirme()">Inscribirme</button>
    </div>
</div>

<div class="card">
    <h2>Cursos con cupo disponible</h2>
    <table>
        <thead><tr><th>Curso</th><th>Capacidad</th><th>Ocupadas</th><th>Libres</th><th>Mínimo</th></tr></thead>
        <tbody id="cursos-disponibles-body"></tbody>
    </table>
</div>
@endif
@endsection
