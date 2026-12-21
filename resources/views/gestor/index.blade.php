@extends('layouts.app')

@section('content')
<style>
    .tarjetas-seccion {
        display: grid;
        grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
        gap: 1rem;
        margin: 1.2rem 0;
    }
    .tarjeta-seccion {
        position: relative;
        overflow: hidden;
        padding: 1.4rem 1.2rem;
        border-radius: 16px;
        background: linear-gradient(145deg, rgba(20, 31, 58, .92), rgba(9, 15, 30, .92));
        border: 1px solid var(--line);
        cursor: pointer;
        transition: .2s;
        text-align: left;
        display: flex; flex-direction: column; gap: .6rem;
    }
    .tarjeta-seccion:hover {
        border-color: rgba(34, 211, 238, .45);
        transform: translateY(-2px);
        box-shadow: 0 12px 30px rgba(34, 211, 238, .15);
    }
    .tarjeta-seccion.activa {
        border-color: var(--cyan);
        background: linear-gradient(145deg, rgba(34, 211, 238, .18), rgba(139, 92, 246, .12));
        box-shadow: 0 0 24px rgba(34, 211, 238, .25);
    }
    .tarjeta-seccion .icono {
        font-size: 1.9rem; line-height: 1;
    }
    .tarjeta-seccion h3 {
        margin: 0; font-size: 1.1rem; font-weight: 800; color: #fff;
    }
    .tarjeta-seccion .icono {
        display: flex; align-items: center; justify-content: center;
        width: 44px; height: 44px; border-radius: 12px;
        background: rgba(148, 163, 184, .1);
        border: 1px solid var(--line);
        flex-shrink: 0;
    }
    .tarjeta-seccion .icono svg {
        width: 24px; height: 24px;
    }
    .tarjeta-seccion .svg-cursos svg { color: var(--cyan); }
    .tarjeta-seccion .svg-estudiantes svg { color: var(--violet); }
    .tarjeta-seccion .svg-inscripciones svg { color: var(--green); }
    .tarjeta-seccion .svg-bajas svg { color: var(--red); }
    .tarjeta-seccion.activa .icono {
        background: rgba(34, 211, 238, .15);
        border-color: var(--cyan);
    }
    .tarjeta-seccion.activa .icono svg { color: var(--cyan); }
    .tarjeta-seccion .conteo {
        margin-top: auto;
        font-size: .72rem; font-weight: 800; letter-spacing: .1em; text-transform: uppercase;
        color: var(--muted); align-self: flex-start;
    }
    .tarjeta-seccion.activa .conteo { color: var(--cyan); }

    .seccion { display: none; }
    .seccion.activa { display: block; }

    .area-secciones {
        display: grid;
        grid-template-columns: minmax(0, 2.2fr) minmax(320px, 1fr);
        align-items: start; gap: 1rem;
        margin-top: 1rem;
    }
    @media (max-width: 980px) { .area-secciones { grid-template-columns: 1fr; } }
</style>

<div class="page-head">
    <div>
        <div class="eyebrow">Centro de operaciones</div>
        <h1>Panel de control</h1>
    </div>
    <span class="pill">Gestor académico</span>
</div>

<div class="grid kpis">
    <div class="kpi red"><span class="label">Cursos en alerta</span><span class="value" id="kpi-alertas">—</span><span class="detail">Por debajo del umbral</span></div>
    <div class="kpi violet"><span class="label">Brecha total</span><span class="value" id="kpi-brecha">—</span><span class="detail">Plazas por cubrir</span></div>
    <div class="kpi cyan"><span class="label">Tasa de ocupación</span><span class="value" id="kpi-ocupacion">—</span><span class="detail">Sobre capacidad total</span></div>
    <div class="kpi green"><span class="label">Plazas ocupadas</span><span class="value" id="kpi-ocupadas">—</span><span class="detail">Inscripciones vigentes</span></div>
    <div class="kpi cyan"><span class="label">Cupos disponibles</span><span class="value" id="kpi-cupos">—</span><span class="detail">Libres en el sistema</span></div>
    <div class="kpi violet"><span class="label">Total de cursos</span><span class="value" id="kpi-cursos">—</span><span class="detail">Catálogo activo</span></div>
    <div class="kpi green"><span class="label">Bajas registradas</span><span class="value" id="kpi-bajas">—</span><span class="detail">Histórico acumulado</span></div>
    <div class="kpi red"><span class="label">Umbral configurado</span><span class="value" id="kpi-umbrales">—</span><span class="detail">Cursos con mínimo</span></div>
</div>

<div class="tarjetas-seccion">
    <div class="tarjeta-seccion activa" data-seccion="cursos">
        <span class="icono svg-cursos">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 0 1 4 4v14a1 1 0 0 1-1 1H6a1 1 0 0 1-1-1V7a1 1 0 0 1 1-1h3z"></path><path d="M22 3h-6a4 4 0 0 0-4 4v14a1 1 0 0 0 1 1h6a1 1 0 0 0 1-1V7a1 1 0 0 0-1-1h3z"></path></svg>
        </span>
        <h3>Cursos</h3>
        <span class="conteo" id="cont-seccion-cursos">—</span>
    </div>
    <div class="tarjeta-seccion" data-seccion="estudiantes">
        <span class="icono svg-estudiantes">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
        </span>
        <h3>Estudiantes</h3>
        <span class="conteo" id="cont-seccion-estudiantes">—</span>
    </div>
    <div class="tarjeta-seccion" data-seccion="inscripciones">
        <span class="icono svg-inscripciones">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"></path><polyline points="14 2 14 8 20 8"></polyline></svg>
        </span>
        <h3>Inscripciones</h3>
        <span class="conteo" id="cont-seccion-inscripciones">—</span>
    </div>
    <div class="tarjeta-seccion" data-seccion="bajas">
        <span class="icono svg-bajas">
            <svg width="28" height="28" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.5" stroke-linecap="round" stroke-linejoin="round"><polyline points="18 6 12 12 6 6"></polyline></svg>
        </span>
        <h3>Bajas</h3>
        <span class="conteo" id="cont-seccion-bajas">—</span>
    </div>
</div>

<div class="area-secciones">
    <div class="grid">
        <!-- SECCIÓN CURSOS -->
        <section data-seccion="cursos" class="seccion activa">
            <div class="card">
                <h2>Ocupación por curso</h2>
                <div class="filtro">
                    <input data-filtro="cursos" placeholder="Buscar curso por nombre…">
                    <button class="btn btn-sm" data-limpiar="cursos">Todos</button>
                    <button class="btn btn-sm btn-primary" onclick="exportarCSV('cursos')">Exportar CSV</button>
                    <span class="conteo" id="conteo-cursos"></span>
                </div>
                <div class="tabla-wrap">
                    <table>
                        <thead><tr>
                            <th data-sort="nombre">Curso ▲▼</th>
                            <th data-sort="ocupadas">Ocupadas ▲▼</th>
                            <th data-sort="capacidad">Capacidad ▲▼</th>
                            <th data-sort="ocupadas">Nivel ▲▼</th>
                            <th>Estado</th>
                            <th>Acciones</th>
                        </tr></thead>
                        <tbody id="tabla-cursos-body"></tbody>
                    </table>
                </div>
            </div>

            <div class="card">
                <h2>Cursos</h2>
                <input type="hidden" id="curso-edit-id">
                <div class="form-row">
                    <input id="curso-nombre" placeholder="Nombre del curso" style="flex:1;min-width:210px">
                    <input id="curso-capacidad" type="number" min="1" placeholder="Capacidad" style="width:120px">
                    <input id="curso-minimo" type="number" min="0" placeholder="Mínimo (opcional)" style="width:155px">
                    <button class="btn btn-primary" id="btn-curso" onclick="guardarCurso()">Registrar curso</button>
                    <button class="btn oculto" id="btn-curso-cancelar" onclick="cancelarCurso()">Cancelar</button>
                </div>
            </div>
        </section>

        <!-- SECCIÓN ESTUDIANTES -->
        <section data-seccion="estudiantes" class="seccion">
            <div class="card">
                <h2>Estudiantes</h2>
                <div class="filtro">
                    <input data-filtro="estudiantes" placeholder="Buscar por cédula, nombre o correo…">
                    <button class="btn btn-sm" data-limpiar="estudiantes">Todos</button>
                    <button class="btn btn-sm btn-primary" onclick="exportarCSV('estudiantes')">Exportar CSV</button>
                    <span class="conteo" id="conteo-estudiantes"></span>
                </div>
                <input type="hidden" id="estudiante-edit-id">
                <div class="form-row">
                    <input id="estudiante-cedula-form" placeholder="Cédula" style="width:160px">
                    <input id="estudiante-nombre-form" placeholder="Nombre" style="flex:1;min-width:170px">
                    <input id="estudiante-email-form" type="email" placeholder="correo@ejemplo.com" style="flex:1;min-width:190px">
                    <button class="btn btn-primary" id="btn-estudiante" onclick="guardarEstudiante()">Agregar estudiante</button>
                    <button class="btn oculto" id="btn-estudiante-cancelar" onclick="cancelarEstudiante()">Cancelar</button>
                </div>
                <div class="tabla-wrap" style="margin-top:.9rem">
                    <table>
                        <thead><tr>
                            <th data-sort="cedula">Cédula ▲▼</th>
                            <th data-sort="nombre">Nombre ▲▼</th>
                            <th data-sort="email">Correo ▲▼</th>
                            <th>Acciones</th>
                        </tr></thead>
                        <tbody id="tabla-estudiantes-body"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- SECCIÓN INSCRIPCIONES -->
        <section data-seccion="inscripciones" class="seccion">
            <div class="card dropdown-card">
                <h2>Inscripciones</h2>
                <div class="filtro">
                    <input data-filtro="inscripciones" placeholder="Buscar por cédula, estudiante o curso…">
                    <button class="btn btn-sm" data-limpiar="inscripciones">Todas</button>
                    <button class="btn btn-sm btn-primary" onclick="exportarCSV('inscripciones')">Exportar CSV</button>
                    <span class="conteo" id="conteo-inscripciones"></span>
                </div>
                <div class="form-row">
                    <div class="dropdown" id="dd-curso" style="min-width:230px"></div>
                    <div class="dropdown" id="dd-estudiante-insc" style="min-width:230px"></div>
                    <button class="btn btn-primary" onclick="inscribir()">Inscribir</button>
                </div>
                <div class="tabla-wrap" style="margin-top:.9rem">
                    <table>
                        <thead><tr>
                            <th data-sort="estudiante">Estudiante ▲▼</th>
                            <th data-sort="curso">Curso ▲▼</th>
                            <th data-sort="fecha_inscripcion">Fecha ▲▼</th>
                            <th>Estado</th>
                            <th>Baja</th>
                        </tr></thead>
                        <tbody id="tabla-inscripciones-body"></tbody>
                    </table>
                </div>
            </div>
        </section>

        <!-- SECCIÓN BAJAS -->
        <section data-seccion="bajas" class="seccion">
            <div class="card">
                <h2>Historial de bajas</h2>
                <div class="filtro">
                    <input data-filtro="bajas" placeholder="Buscar por cédula, curso o motivo…">
                    <button class="btn btn-sm" data-limpiar="bajas">Todas</button>
                    <button class="btn btn-sm btn-primary" onclick="exportarCSV('bajas')">Exportar CSV</button>
                    <span class="conteo" id="conteo-bajas"></span>
                </div>
                <div class="tabla-wrap">
                    <table>
                        <thead><tr>
                            <th data-sort="estudiante">Estudiante ▲▼</th>
                            <th data-sort="curso">Curso ▲▼</th>
                            <th data-sort="fecha_baja">Fecha baja ▲▼</th>
                            <th data-sort="motivo">Motivo ▲▼</th>
                        </tr></thead>
                        <tbody id="tabla-bajas-body"></tbody>
                    </table>
                </div>
            </div>
        </section>
    </div>

    <aside class="grid">
        <div class="card">
            <h2>Ocupación global</h2>
            <div class="anillo" id="anillo" style="--p:0%">
                <strong id="anillo-valor">0%</strong>
                <small>OCUPACIÓN</small>
            </div>
            <ul class="lista" id="lista-alertas"></ul>
        </div>

        <div class="card">
            <h2>Estado de cursos</h2>
            <ul class="lista" id="lista-estados"></ul>
        </div>
    </aside>
</div>
@endsection
