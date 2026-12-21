@extends('layouts.app')

@section('content')
<div class="page-head">
    <div>
        <div class="eyebrow">Portal del estudiante</div>
        <h1>Mi academia</h1>
    </div>
    @if ($estudiante)
        <span class="pill">{{ $estudiante->cedula }} · {{ $estudiante->nombre }}</span>
    @endif
</div>

<div class="card">
    <h2>Actuar como estudiante</h2>
    <div class="form-row">
        <select id="select-actor" style="flex:1;min-width:280px">
            <option value="">Seleccionar estudiante</option>
            @foreach ($estudiantes as $opcion)
                <option value="{{ $opcion->cedula }}">{{ $opcion->cedula }} — {{ $opcion->nombre }}</option>
            @endforeach
        </select>
        <button class="btn btn-primary" onclick="cambiarEstudiante()">Actuar como</button>
    </div>
</div>

@if ($estudiante)
<input type="hidden" id="cedula-activa" value="{{ $estudiante->cedula }}">

<div class="grid kpis" style="margin-top:1rem">
    <div class="kpi green"><span class="label">Mis inscripciones</span><span class="value" id="kpi-mis-inscripciones">—</span><span class="detail">Inscripciones vigentes</span></div>
    <div class="kpi cyan"><span class="label">Cursos disponibles</span><span class="value" id="kpi-cursos-disponibles">—</span><span class="detail">Con cupo abierto</span></div>
    <div class="kpi violet"><span class="label">Cupos libres</span><span class="value" id="kpi-mis-cupos">—</span><span class="detail">En todo el catálogo</span></div>
    <div class="kpi red"><span class="label">Cursos en alerta</span><span class="value" id="kpi-mis-alertas">—</span><span class="detail">Por debajo del mínimo</span></div>
</div>

<div class="grid dashboard" style="margin-top:1rem">
    <div class="grid">
        <div class="card">
            <h2>Mis inscripciones</h2>
            <div class="filtro">
                <input data-filtro="mis" placeholder="Buscar por curso o estado…">
                <button class="btn btn-sm" data-limpiar="mis">Todas</button>
                <span class="conteo" id="conteo-mis"></span>
            </div>
            <div class="tabla-wrap">
                <table>
                    <thead><tr><th>Curso</th><th>Fecha inscripción</th><th>Estado</th></tr></thead>
                    <tbody id="mis-inscripciones-body"></tbody>
                </table>
            </div>
        </div>

        <div class="card">
            <h2>Inscribirme en un curso</h2>
            <div class="form-row">
                <select id="select-mi-curso" style="flex:1;min-width:280px"></select>
                <button class="btn btn-primary" onclick="inscribirme()">Inscribirme</button>
            </div>
        </div>
    </div>

    <aside class="grid">
        <div class="card">
            <h2>Cursos con cupo</h2>
            <ul class="lista" id="lista-mis-cursos"></ul>
        </div>
    </aside>
</div>
@endif
@endsection
