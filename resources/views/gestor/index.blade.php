@extends('layouts.app')

@section('content')
<div class="card">
    <h2>Resumen del día</h2>
    <p><strong>¿Qué cursos necesitan difusión HOY para asegurar su apertura?</strong></p>
    <p>Cursos en alerta: <strong>{{ $resumen['cursos_en_alerta'] }}</strong> ·
       Brecha total: <strong>{{ $resumen['brecha_total_plazas'] }}</strong> plazas ·
       Total cursos: <strong>{{ $resumen['total_cursos'] }}</strong> ·
       Plazas ocupadas: <strong>{{ $resumen['total_ocupadas'] }}</strong></p>
</div>

<div class="card">
    <h2>Panel de ocupación (saldo derivado)</h2>
    <table id="tabla-cursos">
        <thead><tr><th>Curso</th><th>Capacidad</th><th>Mínimo</th><th>Ocupadas</th><th>Cupos libres</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody>
        @forelse ($cursos as $curso)
            <tr data-id="{{ $curso->id }}"
                data-nombre="{{ $curso->nombre }}"
                data-capacidad="{{ $curso->capacidad }}"
                data-minimo="{{ $curso->minimo_apertura ?? '' }}">
                <td>{{ $curso->nombre }}</td>
                <td>{{ $curso->capacidad }}</td>
                <td>{{ $curso->minimo_apertura ?? '—' }}</td>
                <td>{{ $curso->ocupadas }}</td>
                <td>{{ $curso->cupos_disponibles }}</td>
                <td class="{{ $curso->minimo_apertura !== null && $curso->ocupadas < $curso->minimo_apertura ? 'alerta' : 'ok' }}">
                    {{ $curso->minimo_apertura === null ? 'SIN UMBRAL' : ($curso->ocupadas < $curso->minimo_apertura ? 'BAJO MÍNIMO' : 'EN NIVEL') }}
                </td>
                <td>
                    <button class="mini secundario" onclick="editarCurso(this.closest('tr'))">Editar</button>
                    <button class="mini peligro" onclick="eliminarCurso(this.closest('tr').dataset.id)">Eliminar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="vacio">No hay cursos registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Alertas con brecha</h2>
    <table id="tabla-alertas">
        <thead><tr><th>Curso</th><th>Ocupadas</th><th>Mínimo</th><th>Brecha</th></tr></thead>
        <tbody>
        @forelse ($alertas as $alerta)
            <tr><td>{{ $alerta->nombre }}</td><td>{{ $alerta->ocupadas }}</td><td>{{ $alerta->minimo_apertura }}</td><td class="alerta">{{ $alerta->brecha }}</td></tr>
        @empty
            <tr><td colspan="4" class="vacio">Sin alertas: todos los cursos con umbral alcanzaron su mínimo.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>CRUD de cursos</h2>
    <input type="hidden" id="curso-edit-id">
    <div class="form-row">
        <input id="curso-nombre" placeholder="Nombre del curso">
        <input id="curso-capacidad" type="number" min="1" placeholder="Capacidad">
        <input id="curso-minimo" type="number" min="0" placeholder="Mínimo (opcional)">
        <button onclick="guardarCurso()" id="btn-guardar-curso">Registrar curso</button>
        <button class="secundario" onclick="limpiarCurso()">Nuevo</button>
    </div>
</div>

<div class="card">
    <h2>CRUD de estudiantes</h2>
    <input type="hidden" id="estudiante-edit-id">
    <div class="form-row">
        <input id="estudiante-cedula-form" placeholder="Cédula (ej. 1000011)">
        <input id="estudiante-nombre-form" placeholder="Nombre del estudiante">
        <input id="estudiante-email-form" type="email" placeholder="correo@ejemplo.com">
        <button onclick="guardarEstudiante()" id="btn-guardar-estudiante">Agregar estudiante</button>
        <button class="secundario" onclick="limpiarEstudiante()">Nuevo</button>
    </div>
    <table style="margin-top:.75rem">
        <thead><tr><th>Cédula</th><th>Nombre</th><th>Correo</th><th>Acciones</th></tr></thead>
        <tbody>
        @forelse ($estudiantes as $estudiante)
            <tr data-id="{{ $estudiante->id }}"
                data-cedula="{{ $estudiante->cedula }}"
                data-nombre="{{ $estudiante->nombre }}"
                data-email="{{ $estudiante->email }}">
                <td>{{ $estudiante->cedula }}</td>
                <td>{{ $estudiante->nombre }}</td>
                <td>{{ $estudiante->email }}</td>
                <td>
                    <button class="mini secundario" onclick="editarEstudiante(this.closest('tr'))">Editar</button>
                    <button class="mini peligro" onclick="eliminarEstudiante(this.closest('tr').dataset.id)">Eliminar</button>
                </td>
            </tr>
        @empty
            <tr><td colspan="4" class="vacio">No hay estudiantes registrados.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Inscripciones y bajas (gestor)</h2>
    <div class="form-row">
        <select id="curso-id">
            @foreach ($cursos as $curso)<option value="{{ $curso->id }}">{{ $curso->nombre }}</option>@endforeach
        </select>
        <input id="estudiante-cedula" list="cedulas" placeholder="Cédula de identidad (ej. 1000001)">
        <datalist id="cedulas">
            @foreach ($estudiantes as $estudiante)
                <option value="{{ $estudiante->cedula }}">{{ $estudiante->nombre }}</option>
            @endforeach
        </datalist>
        <button onclick="inscribir()">Inscribir estudiante</button>
    </div>
    <table style="margin-top:.75rem">
        <thead><tr><th>Estudiante</th><th>Curso</th><th>Fecha</th><th>Estado</th><th>Baja</th></tr></thead>
        <tbody>
        @forelse ($inscripciones as $inscripcion)
            <tr>
                <td>{{ $inscripcion->cedula }} — {{ $inscripcion->estudiante }}</td>
                <td>{{ $inscripcion->curso }}</td>
                <td>{{ $inscripcion->fecha_inscripcion }}</td>
                <td class="{{ $inscripcion->dada_de_baja ? 'alerta' : 'ok' }}">
                    {{ $inscripcion->dada_de_baja ? 'DE BAJA' : 'VIGENTE' }}
                </td>
                <td>
                    @if (! $inscripcion->dada_de_baja)
                        <input class="mini" id="motivo-{{ $inscripcion->id }}" placeholder="Motivo">
                        <button class="mini" onclick="darBaja('{{ $inscripcion->id }}')">Dar de baja</button>
                    @else
                        <span class="vacio">{{ $inscripcion->motivo }}</span>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="5" class="vacio">No hay inscripciones registradas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Historial de bajas</h2>
    <table>
        <thead><tr><th>Estudiante</th><th>Curso</th><th>Fecha baja</th><th>Motivo</th></tr></thead>
        <tbody>
        @forelse ($bajas as $baja)
            <tr><td>{{ $baja->cedula }} — {{ $baja->estudiante }}</td><td>{{ $baja->curso }}</td><td>{{ $baja->fecha_baja }}</td><td>{{ $baja->motivo }}</td></tr>
        @empty
            <tr><td colspan="4" class="vacio">Aún no hay bajas registradas.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div id="msg"></div>
@endsection
