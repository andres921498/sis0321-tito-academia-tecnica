const toast = document.getElementById('toast');
let toastTimer;

function notify(texto, exito = true) {
  if (!toast) return;
  toast.textContent = texto;
  toast.className = `toast visible ${exito ? 'exito' : 'error'}`;
  clearTimeout(toastTimer);
  toastTimer = setTimeout(() => { toast.className = 'toast'; }, 3200);
}

function esc(valor) {
  return String(valor ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;',
  })[c]);
}

async function api(url, options = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    ...options,
  });
  if (!res.ok) {
    let data = {};
    try { data = await res.json(); } catch (_) {}
    throw new Error(data.detail ?? data.message ?? 'Error en la operación');
  }
  return res.status === 204 ? null : res.json();
}

// ------------------------------------------------------------- Render tables

function badge(texto, tipo) {
  return `<span class="badge ${tipo}">${esc(texto)}</span>`;
}

function renderResumen(r) {
  const set = (id, valor) => { const el = document.getElementById(id); if (el) el.textContent = valor; };
  set('resumen-alertas', r.cursos_en_alerta);
  set('resumen-brecha', r.brecha_total_plazas);
  set('resumen-cursos', r.total_cursos);
  set('resumen-ocupadas', r.total_ocupadas);
}

function renderCursos(cursos) {
  const body = document.getElementById('tabla-cursos-body');
  if (!body) return;
  body.innerHTML = cursos.map((c) => {
    const estado = c.minimo_apertura === null
      ? badge('SIN UMBRAL', 'neutro')
      : (Number(c.ocupadas) < Number(c.minimo_apertura)
        ? badge('BAJO MÍNIMO', 'alerta')
        : badge('EN NIVEL', 'ok'));
    return `<tr data-id="${esc(c.id)}" data-nombre="${esc(c.nombre)}"
                data-capacidad="${esc(c.capacidad)}" data-minimo="${esc(c.minimo_apertura ?? '')}">
      <td>${esc(c.nombre)}</td><td>${esc(c.capacidad)}</td><td>${esc(c.minimo_apertura ?? '—')}</td>
      <td>${esc(c.ocupadas)}</td><td>${esc(c.cupos_disponibles)}</td><td>${estado}</td>
      <td>
        <button class="secundario mini" onclick="editarCurso(this.closest('tr'))">Editar</button>
        <button class="peligro mini" onclick="eliminarCurso('${esc(c.id)}')">Eliminar</button>
      </td>
    </tr>`;
  }).join('') || '<tr><td colspan="7" class="vacio">No hay cursos registrados.</td></tr>';
}

function renderAlertas(alertas) {
  const body = document.getElementById('tabla-alertas-body');
  if (!body) return;
  body.innerHTML = alertas.map((a) => `
    <tr><td>${esc(a.nombre)}</td><td>${esc(a.ocupadas)}</td><td>${esc(a.minimo_apertura)}</td>
        <td>${badge(a.brecha + ' plazas', 'alerta')}</td></tr>
  `).join('') || '<tr><td colspan="4" class="vacio">Sin alertas: todos los cursos con umbral alcanzaron su mínimo.</td></tr>';
}

function renderEstudiantes(estudiantes) {
  const body = document.getElementById('tabla-estudiantes-body');
  if (!body) return;
  body.innerHTML = estudiantes.map((e) => `
    <tr data-id="${esc(e.id)}" data-cedula="${esc(e.cedula)}" data-nombre="${esc(e.nombre)}" data-email="${esc(e.email)}">
      <td>${esc(e.cedula)}</td><td>${esc(e.nombre)}</td><td>${esc(e.email)}</td>
      <td>
        <button class="secundario mini" onclick="editarEstudiante(this.closest('tr'))">Editar</button>
        <button class="peligro mini" onclick="eliminarEstudiante('${esc(e.id)}')">Eliminar</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="4" class="vacio">No hay estudiantes registrados.</td></tr>';
}

function renderInscripciones(inscripciones) {
  const body = document.getElementById('tabla-inscripciones-body');
  if (!body) return;
  body.innerHTML = inscripciones.map((i) => {
    const estado = i.dada_de_baja ? badge('DE BAJA', 'alerta') : badge('VIGENTE', 'ok');
    const accion = i.dada_de_baja
      ? `<span class="vacio">${esc(i.motivo)}</span>`
      : `<input class="mini" id="motivo-${esc(i.id)}" placeholder="Motivo">
         <button class="primario mini" onclick="darBaja('${esc(i.id)}')">Dar de baja</button>`;
    return `<tr><td>${esc(i.cedula)} — ${esc(i.estudiante)}</td><td>${esc(i.curso)}</td>
                <td>${esc(i.fecha_inscripcion)}</td><td>${estado}</td><td>${accion}</td></tr>`;
  }).join('') || '<tr><td colspan="5" class="vacio">No hay inscripciones registradas.</td></tr>';
}

function renderBajas(bajas) {
  const body = document.getElementById('tabla-bajas-body');
  if (!body) return;
  body.innerHTML = bajas.map((b) => `
    <tr><td>${esc(b.cedula)} — ${esc(b.estudiante)}</td><td>${esc(b.curso)}</td>
        <td>${esc(b.fecha_baja)}</td><td>${esc(b.motivo)}</td></tr>
  `).join('') || '<tr><td colspan="4" class="vacio">Aún no hay bajas registradas.</td></tr>';
}

function renderMisInscripciones(items) {
  const body = document.getElementById('mis-inscripciones-body');
  if (!body) return;
  body.innerHTML = items.map((i) => {
    const estado = i.dada_de_baja
      ? badge(`DE BAJA · ${i.motivo}`, 'alerta')
      : badge('VIGENTE', 'ok');
    return `<tr><td>${esc(i.curso)}</td><td>${esc(i.fecha_inscripcion)}</td><td>${estado}</td></tr>`;
  }).join('') || '<tr><td colspan="3" class="vacio">Aún no tienes inscripciones.</td></tr>';
}

function renderCursosDisponibles(cursos) {
  const body = document.getElementById('cursos-disponibles-body');
  if (!body) return;
  const libres = cursos.filter((c) => Number(c.cupos_disponibles) > 0);
  body.innerHTML = libres.map((c) => `
    <tr><td>${esc(c.nombre)}</td><td>${esc(c.capacidad)}</td><td>${esc(c.ocupadas)}</td>
        <td>${badge(c.cupos_disponibles, 'ok')}</td><td>${esc(c.minimo_apertura ?? '—')}</td></tr>
  `).join('') || '<tr><td colspan="5" class="vacio">Todos los cursos están llenos.</td></tr>';
}

function llenarSelects(cursos, estudiantes) {
  const selectCursos = document.getElementById('curso-id');
  if (selectCursos) {
    const anterior = selectCursos.value;
    selectCursos.innerHTML = cursos.map((c) => `<option value="${esc(c.id)}">${esc(c.nombre)}</option>`).join('');
    if (anterior && cursos.some((c) => c.id === anterior)) selectCursos.value = anterior;
  }
  const datalist = document.getElementById('cedulas');
  if (datalist) {
    datalist.innerHTML = estudiantes.map((e) => `<option value="${esc(e.cedula)}">${esc(e.nombre)}</option>`).join('');
  }
}

function llenarMiSelect(cursos) {
  const select = document.getElementById('mi-curso-id');
  if (!select) return;
  const libres = cursos.filter((c) => Number(c.cupos_disponibles) > 0);
  select.innerHTML = libres.map((c) =>
    `<option value="${esc(c.id)}">${esc(c.nombre)} (${esc(c.cupos_disponibles)} cupos)</option>`
  ).join('') || '<option value="">No hay cursos con cupo disponible</option>';
}

async function cargarDatos() {
  try {
    if (document.getElementById('tabla-cursos-body')) {
      const [cursos, alertas, resumen, estudiantes, inscripciones, bajas] = await Promise.all([
        api('/api/cursos'), api('/api/alertas'), api('/api/resumen'),
        api('/api/estudiantes'), api('/api/inscripciones'), api('/api/bajas'),
      ]);
      renderResumen(resumen);
      renderCursos(cursos);
      renderAlertas(alertas);
      renderEstudiantes(estudiantes);
      renderInscripciones(inscripciones);
      renderBajas(bajas);
      llenarSelects(cursos, estudiantes);
    } else if (document.getElementById('mis-inscripciones-body')) {
      const cedula = document.getElementById('cedula-activa')?.value ?? '';
      const [mis, cursos] = await Promise.all([
        api(`/api/inscripciones?cedula=${encodeURIComponent(cedula)}`), api('/api/cursos'),
      ]);
      renderMisInscripciones(mis);
      renderCursosDisponibles(cursos);
      llenarMiSelect(cursos);
    }
  } catch (e) { notify(e.message, false); }
}

// ------------------------------------------------------------------- Cursos

function cursoBody() {
  const minimo = document.getElementById('curso-minimo').value;
  return {
    nombre: document.getElementById('curso-nombre').value,
    capacidad: Number(document.getElementById('curso-capacidad').value),
    minimo_apertura: minimo === '' ? null : Number(minimo),
  };
}

function limpiarCurso() {
  document.getElementById('curso-edit-id').value = '';
  document.getElementById('curso-nombre').value = '';
  document.getElementById('curso-capacidad').value = '';
  document.getElementById('curso-minimo').value = '';
  document.getElementById('btn-curso').textContent = 'Registrar curso';
  document.getElementById('btn-curso-cancelar').classList.add('oculto');
}

async function guardarCurso() {
  const id = document.getElementById('curso-edit-id').value;
  try {
    const r = await api(id ? `/api/cursos/${id}` : '/api/cursos', {
      method: id ? 'PATCH' : 'POST',
      body: JSON.stringify(cursoBody()),
    });
    limpiarCurso();
    notify(r.message, true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

function editarCurso(fila) {
  const d = fila.dataset;
  document.getElementById('curso-edit-id').value = d.id;
  document.getElementById('curso-nombre').value = d.nombre;
  document.getElementById('curso-capacidad').value = d.capacidad;
  document.getElementById('curso-minimo').value = d.minimo;
  document.getElementById('btn-curso').textContent = 'Guardar cambios';
  document.getElementById('btn-curso-cancelar').classList.remove('oculto');
}

function cancelarCurso() { limpiarCurso(); notify('Edición de curso cancelada.'); }

async function eliminarCurso(id) {
  if (!confirm('¿Eliminar este curso? Solo se permite si no tiene inscripciones.')) return;
  try {
    const r = await api(`/api/cursos/${id}`, { method: 'DELETE' });
    notify(r.message, true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

// -------------------------------------------------------------- Estudiantes

function estudianteBody() {
  return {
    cedula: document.getElementById('estudiante-cedula-form').value,
    nombre: document.getElementById('estudiante-nombre-form').value,
    email: document.getElementById('estudiante-email-form').value,
  };
}

function limpiarEstudiante() {
  document.getElementById('estudiante-edit-id').value = '';
  document.getElementById('estudiante-cedula-form').value = '';
  document.getElementById('estudiante-nombre-form').value = '';
  document.getElementById('estudiante-email-form').value = '';
  document.getElementById('btn-estudiante').textContent = 'Agregar estudiante';
  document.getElementById('btn-estudiante-cancelar').classList.add('oculto');
}

async function guardarEstudiante() {
  const id = document.getElementById('estudiante-edit-id').value;
  try {
    const r = await api(id ? `/api/estudiantes/${id}` : '/api/estudiantes', {
      method: id ? 'PATCH' : 'POST',
      body: JSON.stringify(estudianteBody()),
    });
    limpiarEstudiante();
    notify(r.message, true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

function editarEstudiante(fila) {
  const d = fila.dataset;
  document.getElementById('estudiante-edit-id').value = d.id;
  document.getElementById('estudiante-cedula-form').value = d.cedula;
  document.getElementById('estudiante-nombre-form').value = d.nombre;
  document.getElementById('estudiante-email-form').value = d.email;
  document.getElementById('btn-estudiante').textContent = 'Guardar cambios';
  document.getElementById('btn-estudiante-cancelar').classList.remove('oculto');
}

function cancelarEstudiante() { limpiarEstudiante(); notify('Edición de estudiante cancelada.'); }

async function eliminarEstudiante(id) {
  if (!confirm('¿Eliminar este estudiante? Solo se permite si no tiene inscripciones.')) return;
  try {
    const r = await api(`/api/estudiantes/${id}`, { method: 'DELETE' });
    notify(r.message, true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

// ------------------------------------------------------------- Inscripciones

async function inscribir() {
  try {
    const r = await api('/api/inscripciones', {
      method: 'POST',
      body: JSON.stringify({
        curso_id: document.getElementById('curso-id').value,
        estudiante_cedula: document.getElementById('estudiante-cedula').value,
      }),
    });
    notify(r.message, true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

async function darBaja(id) {
  const input = document.getElementById(`motivo-${id}`);
  const motivo = input?.value || 'Sin motivo';
  try {
    await api(`/api/inscripciones/${id}/baja`, {
      method: 'POST',
      body: JSON.stringify({ motivo }),
    });
    notify('Baja registrada.', true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

// ---------------------------------------------------------- Vista estudiante

async function inscribirme() {
  try {
    const r = await api('/api/inscripciones', {
      method: 'POST',
      body: JSON.stringify({
        curso_id: document.getElementById('mi-curso-id').value,
        estudiante_cedula: document.getElementById('cedula-activa').value,
      }),
    });
    notify(r.message, true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

document.addEventListener('DOMContentLoaded', cargarDatos);
