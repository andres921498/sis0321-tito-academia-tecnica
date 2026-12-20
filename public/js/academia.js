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

function pct(parte, total) {
  return Number(total) > 0 ? Math.round((Number(parte) / Number(total)) * 100) : 0;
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

function setText(id, valor) {
  const el = document.getElementById(id);
  if (el) el.textContent = valor;
}

function badge(texto, tipo) {
  return `<span class="badge ${tipo}">${esc(texto)}</span>`;
}

function estadoCurso(curso) {
  if (curso.minimo_apertura === null || curso.minimo_apertura === undefined) {
    return badge('SIN UMBRAL', 'neutro');
  }
  return Number(curso.ocupadas) < Number(curso.minimo_apertura)
    ? badge('BAJO MÍNIMO', 'alerta')
    : badge('EN NIVEL', 'ok');
}

function renderKpis(cursos, resumen) {
  const capacidad = cursos.reduce((s, c) => s + Number(c.capacidad), 0);
  const cupos = cursos.reduce((s, c) => s + Number(c.cupos_disponibles), 0);
  const bajas = cursos.reduce((s, c) => s + Number(c.bajas), 0);
  const umbrales = cursos.filter((c) => c.minimo_apertura !== null).length;
  const proporcion = pct(resumen.total_ocupadas, capacidad);

  setText('kpi-alertas', resumen.cursos_en_alerta);
  setText('kpi-brecha', resumen.brecha_total_plazas);
  setText('kpi-ocupacion', `${proporcion}%`);
  setText('kpi-ocupadas', resumen.total_ocupadas);
  setText('kpi-cupos', cupos);
  setText('kpi-cursos', resumen.total_cursos);
  setText('kpi-bajas', bajas);
  setText('kpi-umbrales', umbrales);

  const anillo = document.getElementById('anillo');
  if (anillo) {
    anillo.style.setProperty('--p', `${proporcion}%`);
    setText('anillo-valor', `${proporcion}%`);
  }
}

function renderCursos(cursos) {
  const body = document.getElementById('tabla-cursos-body');
  if (!body) return;
  body.innerHTML = cursos.map((c) => `
    <tr data-id="${esc(c.id)}" data-nombre="${esc(c.nombre)}"
        data-capacidad="${esc(c.capacidad)}" data-minimo="${esc(c.minimo_apertura ?? '')}">
      <td><strong>${esc(c.nombre)}</strong></td>
      <td>${esc(c.ocupadas)}</td>
      <td>${esc(c.capacidad)}</td>
      <td><div class="barra"><i style="width:${pct(c.ocupadas, c.capacidad)}%"></i></div></td>
      <td>${estadoCurso(c)}</td>
      <td>
        <button class="btn btn-sm" onclick="editarCurso(this.closest('tr'))">Editar</button>
        <button class="btn btn-sm btn-danger" onclick="eliminarCurso('${esc(c.id)}')">Eliminar</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="6" class="vacio">Sin cursos registrados.</td></tr>';
}

function renderAlertas(alertas) {
  const lista = document.getElementById('lista-alertas');
  if (!lista) return;
  lista.innerHTML = alertas.map((a) => `
    <li><strong>${esc(a.nombre)}</strong>${badge(`${a.brecha} plazas`, 'alerta')}</li>
  `).join('') || '<li><span class="vacio">Sin alertas activas.</span></li>';
}

function renderEstados(cursos) {
  const lista = document.getElementById('lista-estados');
  if (!lista) return;
  lista.innerHTML = cursos.map((c) => `
    <li><strong>${esc(c.nombre)}</strong>${estadoCurso(c)}</li>
  `).join('') || '<li><span class="vacio">Sin cursos registrados.</span></li>';
}

function renderEstudiantes(estudiantes) {
  const body = document.getElementById('tabla-estudiantes-body');
  if (!body) return;
  body.innerHTML = estudiantes.map((e) => `
    <tr data-id="${esc(e.id)}" data-cedula="${esc(e.cedula)}"
        data-nombre="${esc(e.nombre)}" data-email="${esc(e.email)}">
      <td><strong>${esc(e.cedula)}</strong></td>
      <td>${esc(e.nombre)}</td>
      <td>${esc(e.email)}</td>
      <td>
        <button class="btn btn-sm" onclick="editarEstudiante(this.closest('tr'))">Editar</button>
        <button class="btn btn-sm btn-danger" onclick="eliminarEstudiante('${esc(e.id)}')">Eliminar</button>
      </td>
    </tr>
  `).join('') || '<tr><td colspan="4" class="vacio">Sin estudiantes registrados.</td></tr>';
}

function renderInscripciones(inscripciones) {
  const body = document.getElementById('tabla-inscripciones-body');
  if (!body) return;
  body.innerHTML = inscripciones.map((i) => {
    const estado = i.dada_de_baja ? badge('DE BAJA', 'alerta') : badge('VIGENTE', 'ok');
    const accion = i.dada_de_baja
      ? `<span class="vacio">${esc(i.motivo)}</span>`
      : `<input class="mini" id="motivo-${esc(i.id)}" placeholder="Motivo">
         <button class="btn btn-sm btn-danger" onclick="darBaja('${esc(i.id)}')">Dar de baja</button>`;
    return `<tr>
      <td><strong>${esc(i.cedula)}</strong> · ${esc(i.estudiante)}</td>
      <td>${esc(i.curso)}</td><td>${esc(i.fecha_inscripcion)}</td>
      <td>${estado}</td><td>${accion}</td>
    </tr>`;
  }).join('') || '<tr><td colspan="5" class="vacio">Sin inscripciones registradas.</td></tr>';
}

function renderBajas(bajas) {
  const body = document.getElementById('tabla-bajas-body');
  if (!body) return;
  body.innerHTML = bajas.map((b) => `
    <tr><td><strong>${esc(b.cedula)}</strong> · ${esc(b.estudiante)}</td>
        <td>${esc(b.curso)}</td><td>${esc(b.fecha_baja)}</td><td>${esc(b.motivo)}</td></tr>
  `).join('') || '<tr><td colspan="4" class="vacio">Sin bajas registradas.</td></tr>';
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

function renderMisInscripciones(items) {
  const body = document.getElementById('mis-inscripciones-body');
  if (!body) return;
  body.innerHTML = items.map((i) => {
    const estado = i.dada_de_baja
      ? badge(`DE BAJA · ${i.motivo}`, 'alerta')
      : badge('VIGENTE', 'ok');
    return `<tr><td><strong>${esc(i.curso)}</strong></td><td>${esc(i.fecha_inscripcion)}</td><td>${estado}</td></tr>`;
  }).join('') || '<tr><td colspan="3" class="vacio">Aún no tienes inscripciones.</td></tr>';
}

function renderCursosDisponibles(cursos) {
  const lista = document.getElementById('lista-mis-cursos');
  if (!lista) return;
  const libres = cursos.filter((c) => Number(c.cupos_disponibles) > 0);
  lista.innerHTML = libres.map((c) => `
    <li><strong>${esc(c.nombre)}</strong>${badge(`${c.cupos_disponibles} cupos`, 'ok')}</li>
  `).join('') || '<li><span class="vacio">Todos los cursos están llenos.</span></li>';
}

function renderKpisEstudiante(mis, cursos, resumen) {
  setText('kpi-mis-inscripciones', mis.filter((i) => !i.dada_de_baja).length);
  setText('kpi-cursos-disponibles', cursos.filter((c) => Number(c.cupos_disponibles) > 0).length);
  setText('kpi-mis-cupos', cursos.reduce((s, c) => s + Number(c.cupos_disponibles), 0));
  setText('kpi-mis-alertas', resumen.cursos_en_alerta);
}

function llenarMiSelect(cursos) {
  const select = document.getElementById('mi-curso-id');
  if (!select) return;
  const libres = cursos.filter((c) => Number(c.cupos_disponibles) > 0);
  select.innerHTML = libres.map((c) =>
    `<option value="${esc(c.id)}">${esc(c.nombre)} · ${esc(c.cupos_disponibles)} cupos</option>`
  ).join('') || '<option value="">Sin cursos disponibles</option>';
}

async function cargarDatos() {
  try {
    if (document.getElementById('tabla-cursos-body')) {
      const [cursos, alertas, resumen, estudiantes, inscripciones, bajas] = await Promise.all([
        api('/api/cursos'), api('/api/alertas'), api('/api/resumen'),
        api('/api/estudiantes'), api('/api/inscripciones'), api('/api/bajas'),
      ]);
      renderKpis(cursos, resumen);
      renderCursos(cursos);
      renderAlertas(alertas);
      renderEstados(cursos);
      renderEstudiantes(estudiantes);
      renderInscripciones(inscripciones);
      renderBajas(bajas);
      llenarSelects(cursos, estudiantes);
    } else if (document.getElementById('mis-inscripciones-body')) {
      const cedula = document.getElementById('cedula-activa')?.value ?? '';
      const [mis, cursos, resumen] = await Promise.all([
        api(`/api/inscripciones?cedula=${encodeURIComponent(cedula)}`),
        api('/api/cursos'),
        api('/api/resumen'),
      ]);
      renderMisInscripciones(mis);
      renderCursosDisponibles(cursos);
      renderKpisEstudiante(mis, cursos, resumen);
      llenarMiSelect(cursos);
    }
  } catch (e) { notify(e.message, false); }
}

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
  try {
    await api(`/api/inscripciones/${id}/baja`, {
      method: 'POST',
      body: JSON.stringify({ motivo: input?.value || 'Sin motivo' }),
    });
    notify('Baja registrada.', true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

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
