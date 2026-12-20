const msg = document.getElementById('msg');

function show(text, isError = false) {
  if (!msg) return;
  msg.textContent = text;
  msg.className = isError ? 'error' : '';
}

async function request(url, options = {}) {
  const res = await fetch(url, {
    headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
    ...options,
  });
  if (!res.ok) {
    let detail = 'Error en la operación';
    try { detail = (await res.json()).detail ?? detail; } catch (_) {}
    throw new Error(detail);
  }
  return res.status === 204 ? null : res.json();
}

// ------------------------------------------------------------------ Cursos

function cursoBody() {
  const minimo = document.getElementById('curso-minimo').value;
  return {
    nombre: document.getElementById('curso-nombre').value,
    capacidad: Number(document.getElementById('curso-capacidad').value),
    minimo_apertura: minimo === '' ? null : Number(minimo),
  };
}

async function guardarCurso() {
  const id = document.getElementById('curso-edit-id').value;
  try {
    if (id) {
      await request(`/api/cursos/${id}`, { method: 'PATCH', body: JSON.stringify(cursoBody()) });
      show('Curso actualizado. Recargando…');
    } else {
      await request('/api/cursos', { method: 'POST', body: JSON.stringify(cursoBody()) });
      show('Curso creado. Recargando…');
    }
    location.reload();
  } catch (e) { show(e.message, true); }
}

function editarCurso(fila) {
  const d = fila.dataset;
  document.getElementById('curso-edit-id').value = d.id;
  document.getElementById('curso-nombre').value = d.nombre;
  document.getElementById('curso-capacidad').value = d.capacidad;
  document.getElementById('curso-minimo').value = d.minimo;
  document.getElementById('btn-guardar-curso').textContent = 'Actualizar curso';
  show(`Editando «${d.nombre}».`);
}

function limpiarCurso() {
  document.getElementById('curso-edit-id').value = '';
  document.getElementById('curso-nombre').value = '';
  document.getElementById('curso-capacidad').value = '';
  document.getElementById('curso-minimo').value = '';
  document.getElementById('btn-guardar-curso').textContent = 'Registrar curso';
  show('Formulario de curso listo para uno nuevo.');
}

async function eliminarCurso(id) {
  if (!confirm('¿Eliminar este curso? Solo se permite si no tiene inscripciones.')) return;
  try {
    await request(`/api/cursos/${id}`, { method: 'DELETE' });
    show('Curso eliminado. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}

// -------------------------------------------------------------- Estudiantes

function estudianteBody() {
  return {
    cedula: document.getElementById('estudiante-cedula-form').value,
    nombre: document.getElementById('estudiante-nombre-form').value,
    email: document.getElementById('estudiante-email-form').value,
  };
}

async function guardarEstudiante() {
  const id = document.getElementById('estudiante-edit-id').value;
  try {
    if (id) {
      await request(`/api/estudiantes/${id}`, { method: 'PATCH', body: JSON.stringify(estudianteBody()) });
      show('Estudiante actualizado. Recargando…');
    } else {
      await request('/api/estudiantes', { method: 'POST', body: JSON.stringify(estudianteBody()) });
      show('Estudiante agregado. Recargando…');
    }
    location.reload();
  } catch (e) { show(e.message, true); }
}

function editarEstudiante(fila) {
  const d = fila.dataset;
  document.getElementById('estudiante-edit-id').value = d.id;
  document.getElementById('estudiante-cedula-form').value = d.cedula;
  document.getElementById('estudiante-nombre-form').value = d.nombre;
  document.getElementById('estudiante-email-form').value = d.email;
  document.getElementById('btn-guardar-estudiante').textContent = 'Actualizar estudiante';
  show(`Editando a ${d.nombre}.`);
}

function limpiarEstudiante() {
  document.getElementById('estudiante-edit-id').value = '';
  document.getElementById('estudiante-cedula-form').value = '';
  document.getElementById('estudiante-nombre-form').value = '';
  document.getElementById('estudiante-email-form').value = '';
  document.getElementById('btn-guardar-estudiante').textContent = 'Agregar estudiante';
  show('Formulario de estudiante listo para uno nuevo.');
}

async function eliminarEstudiante(id) {
  if (!confirm('¿Eliminar este estudiante? Solo se permite si no tiene inscripciones.')) return;
  try {
    await request(`/api/estudiantes/${id}`, { method: 'DELETE' });
    show('Estudiante eliminado. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}

// ------------------------------------------------------------- Inscripciones

async function inscribir() {
  try {
    await request('/api/inscripciones', {
      method: 'POST',
      body: JSON.stringify({
        curso_id: document.getElementById('curso-id').value,
        estudiante_cedula: document.getElementById('estudiante-cedula').value,
      }),
    });
    show('Inscripción registrada. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}

async function darBaja(id) {
  const motivo = document.getElementById(`motivo-${id}`).value || 'Sin motivo';
  try {
    await request(`/api/inscripciones/${id}/baja`, {
      method: 'POST',
      body: JSON.stringify({ motivo }),
    });
    show('Baja registrada. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}

// ---------------------------------------------------------- Vista estudiante

async function inscribirme() {
  try {
    await request('/api/inscripciones', {
      method: 'POST',
      body: JSON.stringify({
        curso_id: document.getElementById('mi-curso-id').value,
        estudiante_cedula: document.getElementById('mi-cedula').value,
      }),
    });
    show('Inscripción registrada. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}

async function darBajaComoEstudiante(id) {
  if (!confirm('¿Dar de baja esta inscripción?')) return;
  try {
    await request(`/api/inscripciones/${id}/baja`, {
      method: 'POST',
      body: JSON.stringify({
        motivo: 'Baja solicitada por el estudiante',
        cedula: document.getElementById('mi-cedula').value,
      }),
    });
    show('Baja registrada. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}
