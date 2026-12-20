@extends('layouts.app')

@section('content')
<div class="card">
    <h2>Resumen del día</h2>
    <p><strong>¿Qué cursos necesitan difusión HOY para asegurar su apertura?</strong></p>
    <p>Cursos en alerta: <strong id="resumen-alertas">{{ $resumen['cursos_en_alerta'] }}</strong> ·
       Brecha total: <strong id="resumen-brecha">{{ $resumen['brecha_total_plazas'] }}</strong> plazas</p>
</div>

<div class="card">
    <h2>Panel de ocupación (saldo derivado)</h2>
    <table id="tabla-cursos">
        <thead><tr><th>Curso</th><th>Capacidad</th><th>Mínimo</th><th>Ocupadas</th><th>Cupos libres</th><th>Estado</th></tr></thead>
        <tbody>
        @foreach ($cursos as $curso)
            <tr data-id="{{ $curso->id }}">
                <td>{{ $curso->nombre }}</td>
                <td>{{ $curso->capacidad }}</td>
                <td>{{ $curso->minimo_apertura ?? '—' }}</td>
                <td>{{ $curso->ocupadas }}</td>
                <td>{{ $curso->cupos_disponibles }}</td>
                <td class="{{ $curso->minimo_apertura !== null && $curso->ocupadas < $curso->minimo_apertura ? 'alerta' : 'ok' }}">
                    {{ $curso->minimo_apertura === null ? 'SIN UMBRAL' : ($curso->ocupadas < $curso->minimo_apertura ? 'BAJO MÍNIMO' : 'EN NIVEL') }}
                </td>
            </tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Alertas con brecha</h2>
    <table id="tabla-alertas">
        <thead><tr><th>Curso</th><th>Ocupadas</th><th>Mínimo</th><th>Brecha</th></tr></thead>
        <tbody>
        @foreach ($alertas as $alerta)
            <tr><td>{{ $alerta->nombre }}</td><td>{{ $alerta->ocupadas }}</td><td>{{ $alerta->minimo_apertura }}</td><td class="alerta">{{ $alerta->brecha }}</td></tr>
        @endforeach
        </tbody>
    </table>
</div>

<div class="card">
    <h2>Operaciones</h2>
    <div class="form-row">
        <input id="nuevo-nombre" placeholder="Nombre del curso">
        <input id="nueva-capacidad" type="number" min="1" placeholder="Capacidad">
        <input id="nuevo-minimo" type="number" min="0" placeholder="Mínimo (opcional)">
        <button onclick="crearCurso()">Registrar curso</button>
    </div>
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
    <div class="form-row">
        <input id="baja-inscripcion-id" placeholder="ID de inscripción (UUID)">
        <input id="baja-motivo" placeholder="Motivo de baja">
        <button onclick="darBaja()">Dar de baja</button>
    </div>
    <div id="msg"></div>
</div>
@endsection
