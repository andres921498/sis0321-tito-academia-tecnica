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
    <form method="GET" action="/estudiante" class="form-row">
        <select name="cedula" style="flex:1;min-width:260px">
            @foreach ($estudiantes as $opcion)
                <option value="{{ $opcion->cedula }}" {{ $opcion->cedula === $cedulaActiva ? 'selected' : '' }}>
                    {{ $opcion->cedula }} — {{ $opcion->nombre }}
                </option>
            @endforeach
        </select>
        <button class="btn btn-primary">Actuar como</button>
    </form>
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
                <select id="mi-curso-id" style="flex:1;min-width:260px"></select>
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
