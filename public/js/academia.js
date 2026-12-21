const toast = document.getElementById('toast');
let toastTimer;
const datos = { cursos: [], alertas: [], resumen: {}, estudiantes: [], inscripciones: [], bajas: [], mis: [] };
const combos = {};
const sortState = { cursos: null, estudiantes: null, inscripciones: null, bajas: null, mis: null };
let seccionActiva = 'cursos';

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

function filtrar(lista, texto, campos) {
  if (!texto) return lista;
  return lista.filter((item) => campos.some((campo) =>
    String(item[campo] ?? '').toLowerCase().includes(texto)
  ));
}

function textoFiltro(clave) {
  const el = document.querySelector(`[data-filtro="${clave}"]`);
  return el ? el.value.trim().toLowerCase() : '';
}

function valorCombo(id) {
  return document.getElementById(id)?.querySelector('.combo-valor')?.value ?? '';
}

function textoOpcion(opciones, valor) {
  return opciones.find((o) => String(o.valor) === String(valor))?.texto ?? '';
}

function inicializarCombo(id, opciones, valorInicial, placeholder, nombre) {
  const root = document.getElementById(id);
  if (!root) {
    console.warn('Combo no encontrado en el DOM:', id);
    return;
  }
  const anterior = valorCombo(id);
  const valor = anterior && opciones.some((o) => String(o.valor) === String(anterior))
    ? anterior
    : valorInicial;
  combos[id] = { opciones, valor, placeholder };
  root.innerHTML = `
    <button type="button" class="combo-trigger" id="${id}-trigger">
      <span class="combo-texto">${esc(textoOpcion(opciones, valor) || placeholder)}</span>
      <span class="combo-icono">▾</span>
    </button>
    <div class="combo-panel oculto" id="${id}-panel">
      <input class="combo-buscar" id="${id}-buscar" placeholder="Buscar…">
      <div class="combo-lista" id="${id}-lista"></div>
    </div>
    <input type="hidden" class="combo-valor" ${nombre ? `name="${esc(nombre)}"` : ''} value="${esc(valor)}">
  `;
  const trigger = document.getElementById(`${id}-trigger`);
  const panel = document.getElementById(`${id}-panel`);
  const lista = document.getElementById(`${id}-lista`);
  const buscar = document.getElementById(`${id}-buscar`);

  if (trigger) {
    trigger.onclick = (e) => {
      e.stopPropagation();
      abrirCombo(id);
    };
  }
  if (buscar) {
    buscar.oninput = (e) => {
      e.stopPropagation();
      renderOpcionesCombo(id);
    };
  }
  if (lista) {
    lista.onclick = (e) => {
      e.stopPropagation();
      const opcion = e.target.closest('.combo-opcion');
      if (opcion) elegirCombo(id, opcion.dataset.valor);
    };
  }
  if (panel) {
    panel.onclick = (e) => e.stopPropagation();
  }
  renderOpcionesCombo(id);
}

function renderOpcionesCombo(id) {
  const combo = combos[id];
  if (!combo) return;
  const lista = document.getElementById(`${id}-lista`);
  if (!lista) return;
  const busqueda = (document.getElementById(`${id}-buscar`)?.value ?? '').toLowerCase();
  const visibles = combo.opciones.filter((o) => o.texto.toLowerCase().includes(busqueda));
  lista.innerHTML = visibles.map((o) => `
    <div class="combo-opcion ${String(o.valor) === String(combo.valor) ? 'seleccionada' : ''}"
         data-valor="${esc(o.valor)}">${esc(o.texto)}</div>
  `).join('') || '<div class="combo-vacio">Sin coincidencias</div>';
}

function abrirCombo(id) {
  const panel = document.getElementById(`${id}-panel`);
  const trigger = document.getElementById(`${id}-trigger`);
  if (!panel || !trigger) return;
  const estaAbierto = !panel.classList.contains('oculto');
  document.querySelectorAll('.combo-panel').forEach((p) => p.classList.add('oculto'));
  document.querySelectorAll('.combo-trigger').forEach((t) => t.classList.remove('activo'));
  if (!estaAbierto) {
    panel.classList.remove('oculto');
    trigger.classList.add('activo');
    const buscador = document.getElementById(`${id}-buscar`);
    if (buscador) { buscador.value = ''; buscador.focus(); }
    renderOpcionesCombo(id);
  }
}

function elegirCombo(id, valor) {
  const combo = combos[id];
  if (!combo) return;
  combo.valor = valor;
  const hidden = document.getElementById(id)?.querySelector('.combo-valor');
  if (hidden) hidden.value = valor;
  const texto = textoOpcion(combo.opciones, valor) || combo.placeholder;
  const etiqueta = document.getElementById(id)?.querySelector('.combo-texto');
  if (etiqueta) etiqueta.textContent = texto;
  const panel = document.getElementById(`${id}-panel`);
  const trigger = document.getElementById(`${id}-trigger`);
  if (panel) panel.classList.add('oculto');
  if (trigger) trigger.classList.remove('activo');
  renderOpcionesCombo(id);
}

document.addEventListener('click', (e) => {
  document.querySelectorAll('.combo-panel:not(.oculto)').forEach((panel) => {
    if (!panel.contains(e.target)) {
      panel.classList.add('oculto');
      const trigger = panel.previousElementSibling;
      if (trigger && trigger.classList.contains('combo-trigger')) {
        trigger.classList.remove('activo');
      }
    }
  });
});

function mostrarSeccion(id) {
  seccionActiva = id;
  document.querySelectorAll('.tarjeta-seccion').forEach(t => t.classList.remove('activa'));
  document.querySelector(`.tarjeta-seccion[data-seccion="${id}"]`)?.classList.add('activa');
  document.querySelectorAll('.seccion').forEach(s => s.classList.remove('activa'));
  document.querySelector(`.seccion[data-seccion="${id}"]`)?.classList.add('activa');
  renderTablas();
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
  `).join('') || '<tr><td colspan="6" class="vacio">Sin coincidencias.</td></tr>';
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
  `).join('') || '<tr><td colspan="4" class="vacio">Sin coincidencias.</td></tr>';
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
  }).join('') || '<tr><td colspan="5" class="vacio">Sin coincidencias.</td></tr>';
}

function renderBajas(bajas) {
  const body = document.getElementById('tabla-bajas-body');
  if (!body) return;
  body.innerHTML = bajas.map((b) => `
    <tr><td><strong>${esc(b.cedula)}</strong> · ${esc(b.estudiante)}</td>
        <td>${esc(b.curso)}</td><td>${esc(b.fecha_baja)}</td><td>${esc(b.motivo)}</td></tr>
  `).join('') || '<tr><td colspan="4" class="vacio">Sin coincidencias.</td></tr>';
}

function renderMisInscripciones(items) {
  const body = document.getElementById('mis-inscripciones-body');
  if (!body) return;
  body.innerHTML = items.map((i) => {
    const estado = i.dada_de_baja
      ? badge(`DE BAJA · ${i.motivo}`, 'alerta')
      : badge('VIGENTE', 'ok');
    return `<tr><td><strong>${esc(i.curso)}</strong></td><td>${esc(i.fecha_inscripcion)}</td><td>${estado}</td></tr>`;
  }).join('') || '<tr><td colspan="3" class="vacio">Sin coincidencias.</td></tr>';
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

function aplicarOrdenamiento(tabla, items) {
  const s = sortState[tabla];
  if (!s) return items;
  const dir = s.dir === 'asc' ? 1 : -1;
  return [...items].sort((a, b) => {
    const va = String(a[s.col] ?? '').toLowerCase();
    const vb = String(b[s.col] ?? '').toLowerCase();
    if (va < vb) return -1 * dir;
    if (va > vb) return 1 * dir;
    return 0;
  });
}

function ordenarPor(tabla, columna) {
  const s = sortState[tabla];
  if (s && s.col === columna) {
    s.dir = s.dir === 'asc' ? 'desc' : 'asc';
  } else {
    sortState[tabla] = { col: columna, dir: 'asc' };
  }
  renderTablas();
}

function exportarCSV(tabla) {
  let items, encabezados, nombreArchivo;
  const filtroTexto = textoFiltro(tabla);

  if (tabla === 'cursos') {
    items = filtrar(datos.cursos, filtroTexto, ['nombre']);
    encabezados = ['Curso', 'Ocupadas', 'Capacidad', 'Nivel', 'Estado'];
    nombreArchivo = 'cursos';
  } else if (tabla === 'estudiantes') {
    items = filtrar(datos.estudiantes, filtroTexto, ['cedula', 'nombre', 'email']);
    encabezados = ['Cédula', 'Nombre', 'Correo'];
    nombreArchivo = 'estudiantes';
  } else if (tabla === 'inscripciones') {
    items = datos.inscripciones.map((i) => ({
      ...i, estado: i.dada_de_baja ? 'de baja' : 'vigente',
    }));
    items = filtrar(items, filtroTexto, ['cedula', 'estudiante', 'curso', 'estado', 'motivo']);
    encabezados = ['Cédula', 'Estudiante', 'Curso', 'Fecha', 'Estado', 'Motivo'];
    nombreArchivo = 'inscripciones';
  } else if (tabla === 'bajas') {
    items = filtrar(datos.bajas, filtroTexto, ['cedula', 'estudiante', 'curso', 'motivo']);
    encabezados = ['Cédula', 'Estudiante', 'Curso', 'Fecha baja', 'Motivo'];
    nombreArchivo = 'bajas';
  } else {
    return;
  }

  items = aplicarOrdenamiento(tabla, items);

  const filas = items.map((item) => {
    if (tabla === 'cursos') {
      return [item.nombre, item.ocupadas, item.capacidad,
        `${pct(item.ocupadas, item.capacidad)}%`,
        Number(item.ocupadas) < Number(item.minimo_apertura ?? 0) ? 'BAJO MÍNIMO' : 'EN NIVEL'];
    }
    if (tabla === 'estudiantes') {
      return [item.cedula, item.nombre, item.email];
    }
    if (tabla === 'inscripciones') {
      return [item.cedula, item.estudiante, item.curso, item.fecha_inscripcion, item.estado, item.motivo ?? ''];
    }
    if (tabla === 'bajas') {
      return [item.cedula, item.estudiante, item.curso, item.fecha_baja, item.motivo];
    }
    return [];
  });

  const csv = [encabezados, ...filas]
    .map((fila) => fila.map((celda) => {
      const texto = String(celda ?? '');
      if (texto.includes(',') || texto.includes('"') || texto.includes('\n')) {
        return '"' + texto.replace(/"/g, '""') + '"';
      }
      return texto;
    }).join(','))
    .join('\r\n');

  const bom = '\uFEFF';
  const blob = new Blob([bom + csv], { type: 'text/csv;charset=utf-8;' });
  const url = URL.createObjectURL(blob);
  const a = document.createElement('a');
  a.href = url;
  a.download = `${nombreArchivo}_${new Date().toISOString().slice(0, 10)}.csv`;
  document.body.appendChild(a);
  a.click();
  document.body.removeChild(a);
  URL.revokeObjectURL(url);
  notify(`CSV exportado: ${a.download}`, true);
}

function renderTablas() {
  if (document.getElementById('tabla-cursos-body')) {
    const cursos = aplicarOrdenamiento('cursos',
      filtrar(datos.cursos, textoFiltro('cursos'), ['nombre']));
    renderCursos(cursos);
    setText('conteo-cursos', `${cursos.length} de ${datos.cursos.length}`);
    setText('cont-seccion-cursos', cursos.length);

    const estudiantes = aplicarOrdenamiento('estudiantes',
      filtrar(datos.estudiantes, textoFiltro('estudiantes'), ['cedula', 'nombre', 'email']));
    renderEstudiantes(estudiantes);
    setText('conteo-estudiantes', `${estudiantes.length} de ${datos.estudiantes.length}`);
    setText('cont-seccion-estudiantes', estudiantes.length);

    const inscripciones = aplicarOrdenamiento('inscripciones',
      filtrar(datos.inscripciones.map((i) => ({
        ...i, estado: i.dada_de_baja ? 'de baja' : 'vigente',
      })), textoFiltro('inscripciones'),
      ['cedula', 'estudiante', 'curso', 'estado', 'motivo']));
    renderInscripciones(inscripciones);
    setText('conteo-inscripciones', `${inscripciones.length} de ${datos.inscripciones.length}`);
    setText('cont-seccion-inscripciones', inscripciones.length);

    const bajas = aplicarOrdenamiento('bajas',
      filtrar(datos.bajas, textoFiltro('bajas'), ['cedula', 'estudiante', 'curso', 'motivo']));
    renderBajas(bajas);
    setText('conteo-bajas', `${bajas.length} de ${datos.bajas.length}`);
    setText('cont-seccion-bajas', bajas.length);
  } else if (document.getElementById('mis-inscripciones-body')) {
    const mis = datos.mis.map((i) => ({
      ...i, estado: i.dada_de_baja ? 'de baja' : 'vigente',
    }));
    const filtradas = aplicarOrdenamiento('mis',
      filtrar(mis, textoFiltro('mis'), ['curso', 'estado', 'fecha_inscripcion']));
    renderMisInscripciones(filtradas);
    setText('conteo-mis', `${filtradas.length} de ${datos.mis.length}`);
  }
}

function llenarCombosGestor() {
  const cursos = datos.cursos.map((c) => ({ valor: c.id, texto: c.nombre }));
  const estudiantes = datos.estudiantes.map((e) => ({
    valor: e.cedula, texto: `${e.cedula} — ${e.nombre}`,
  }));
  inicializarCombo('combo-curso', cursos, cursos[0]?.valor ?? '', 'Seleccionar curso');
  inicializarCombo('combo-estudiante-insc', estudiantes, estudiantes[0]?.valor ?? '', 'Seleccionar estudiante');
}

function cambiarEstudiante() {
  const cedula = valorCombo('combo-actor');
  if (!cedula) { notify('Selecciona un estudiante.', false); return; }
  location.href = `/estudiante?cedula=${encodeURIComponent(cedula)}`;
}

function llenarCombosEstudiante(cedula) {
  const actores = datos.estudiantes.map((e) => ({
    valor: e.cedula, texto: `${e.cedula} — ${e.nombre}`,
  }));
  inicializarCombo('combo-actor', actores, cedula, 'Seleccionar estudiante', 'cedula');
  inicializarCombo('combo-mi-curso', datos.cursos.map((c) => ({
    valor: c.id,
    texto: `${c.nombre} · ${Number(c.cupos_disponibles) > 0 ? c.cupos_disponibles + ' cupos' : 'LLENO'}`,
    lleno: Number(c.cupos_disponibles) === 0,
  })), datos.cursos[0]?.id ?? '', 'Seleccionar curso');
}

async function cargarDatos() {
  try {
    if (document.getElementById('tabla-cursos-body')) {
      const [cursos, alertas, resumen, estudiantes, inscripciones, bajas] = await Promise.all([
        api('/api/cursos'), api('/api/alertas'), api('/api/resumen'),
        api('/api/estudiantes'), api('/api/inscripciones'), api('/api/bajas'),
      ]);
      Object.assign(datos, { cursos, alertas, resumen, estudiantes, inscripciones, bajas });
      renderKpis(cursos, resumen);
      renderAlertas(alertas);
      renderEstados(cursos);
      renderTablas();
      llenarCombosGestor();
    } else if (document.getElementById('mis-inscripciones-body')) {
      const cedula = document.getElementById('cedula-activa')?.value ?? '';
      const [mis, cursos, resumen, estudiantes] = await Promise.all([
        api(`/api/inscripciones?cedula=${encodeURIComponent(cedula)}`),
        api('/api/cursos'), api('/api/resumen'), api('/api/estudiantes'),
      ]);
      Object.assign(datos, { mis, cursos, resumen, estudiantes });
      renderTablas();
      renderCursosDisponibles(cursos);
      renderKpisEstudiante(mis, cursos, resumen);
      llenarCombosEstudiante(cedula);
    } else if (document.getElementById('combo-actor')) {
      // Vista estudiante sin estudiante activo: llenar combo de actores para elegir
      const [estudiantes] = await Promise.all([
        api('/api/estudiantes'),
      ]);
      Object.assign(datos, { estudiantes });
      llenarCombosEstudiante('');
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
  const cursoId = valorCombo('combo-curso');
  const cedula = valorCombo('combo-estudiante-insc');
  if (!cursoId || !cedula) { notify('Selecciona un curso y un estudiante.', false); return; }
  try {
    const r = await api('/api/inscripciones', {
      method: 'POST',
      body: JSON.stringify({ curso_id: cursoId, estudiante_cedula: cedula }),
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
  const cursoId = valorCombo('combo-mi-curso');
  if (!cursoId) { notify('Selecciona un curso.', false); return; }
  try {
    const r = await api('/api/inscripciones', {
      method: 'POST',
      body: JSON.stringify({
        curso_id: cursoId,
        estudiante_cedula: document.getElementById('cedula-activa')?.value ?? '',
      }),
    });
    notify(r.message, true);
    await cargarDatos();
  } catch (e) { notify(e.message, false); }
}

document.querySelectorAll('[data-filtro]').forEach((input) => {
  input.addEventListener('input', renderTablas);
});
document.querySelectorAll('[data-limpiar]').forEach((boton) => {
  boton.addEventListener('click', () => {
    const input = document.querySelector(`[data-filtro="${boton.dataset.limpiar}"]`);
    if (input) input.value = '';
    renderTablas();
  });
});
document.querySelectorAll('th[data-sort]').forEach((th) => {
  th.addEventListener('click', () => {
    const tbody = th.closest('table')?.querySelector('tbody');
    const tabla = tbody?.id?.replace('tabla-', '').replace('-body', '') || '';
    const columna = th.dataset.sort;
    if (tabla && columna) ordenarPor(tabla, columna);
  });
});

document.querySelectorAll('.tarjeta-seccion').forEach((tarjeta) => {
  tarjeta.addEventListener('click', () => {
    const id = tarjeta.dataset.seccion;
    if (id) mostrarSeccion(id);
  });
});

document.addEventListener('DOMContentLoaded', cargarDatos);
