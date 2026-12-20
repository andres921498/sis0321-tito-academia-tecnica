@extends('layouts.app')

@section('content')
<div class="card">
    <h2>Resumen del día</h2>
    <p class="nota"><strong>¿Qué cursos necesitan difusión HOY para asegurar su apertura?</strong> Esta respuesta se recalcula sola después de cada operación.</p>
    <div class="resumen">
        <div class="metric"><span>Cursos en alerta</span><strong id="resumen-alertas">—</strong></div>
        <div class="metric"><span>Brecha total</span><strong id="resumen-brecha">—</strong></div>
        <div class="metric"><span>Total cursos</span><strong id="resumen-cursos">—</strong></div>
        <div class="metric"><span>Plazas ocupadas</span><strong id="resumen-ocupadas">—</strong></div>
    </div>
</div>

<div class="card">
    <h2>Ocupación por curso</h2>
    <table>
        <thead><tr><th>Curso</th><th>Capacidad</th><th>Mínimo</th><th>Ocupadas</th><th>Libres</th><th>Estado</th><th>Acciones</th></tr></thead>
        <tbody id="tabla-cursos-body"></tbody>
    </table>
</div>

<div class="card">
    <h2>Alertas con brecha</h2>
    <table>
        <thead><tr><th>Curso</th><th>Ocupadas</th><th>Mínimo</th><th>Brecha</th></tr></thead>
        <tbody id="tabla-alertas-body"></tbody>
    </table>
</div>

<div class="card">
    <h2>Cursos</h2>
    <input type="hidden" id="curso-edit-id">
    <div class="form-row">
        <input id="curso-nombre" placeholder="Nombre del curso" style="flex:1;min-width:220px">
        <input id="curso-capacidad" type="number" min="1" placeholder="Capacidad" style="width:120px">
        <input id="curso-minimo" type="number" min="0" placeholder="Mínimo (opcional)" style="width:150px">
        <button class="primario" id="btn-curso" onclick="guardarCurso()">Registrar curso</button>
        <button class="secundario oculto" id="btn-curso-cancelar" onclick="cancelarCurso()">Cancelar edición</button>
    </div>
</div>

<div class="card">
    <h2>Estudiantes</h2>
    <input type="hidden" id="estudiante-edit-id">
    <div class="form-row">
        <input id="estudiante-cedula-form" placeholder="Cédula (ej. 1000011)" style="width:170px">
        <input id="estudiante-nombre-form" placeholder="Nombre" style="flex:1;min-width:180px">
        <input id="estudiante-email-form" type="email" placeholder="correo@ejemplo.com" style="flex:1;min-width:200px">
        <button class="primario" id="btn-estudiante" onclick="guardarEstudiante()">Agregar estudiante</button>
        <button class="secundario oculto" id="btn-estudiante-cancelar" onclick="cancelarEstudiante()">Cancelar edición</button>
    </div>
    <table style="margin-top:.9rem">
        <thead><tr><th>Cédula</th><th>Nombre</th><th>Correo</th><th>Acciones</th></tr></thead>
        <tbody id="tabla-estudiantes-body"></tbody>
    </table>
</div>

<div class="card">
    <h2>Inscripciones</h2>
    <div class="form-row">
        <select id="curso-id"></select>
        <input id="estudiante-cedula" list="cedulas" placeholder="Cédula del estudiante" style="width:180px">
        <datalist id="cedulas"></datalist>
        <button class="primario" onclick="inscribir()">Inscribir</button>
    </div>
    <table style="margin-top:.9rem">
        <thead><tr><th>Estudiante</th><th>Curso</th><th>Fecha</th><th>Estado</th><th>Baja (solo gestor)</th></tr></thead>
        <tbody id="tabla-inscripciones-body"></tbody>
    </table>
</div>

<div class="card">
    <h2>Historial de bajas</h2>
    <table>
        <thead><tr><th>Estudiante</th><th>Curso</th><th>Fecha baja</th><th>Motivo</th></tr></thead>
        <tbody id="tabla-bajas-body"></tbody>
    </table>
</div>
@endsection
