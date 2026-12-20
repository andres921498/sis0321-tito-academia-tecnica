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

async function crearCurso() {
  try {
    const capacidad = Number(document.getElementById('nueva-capacidad').value);
    const minimo = document.getElementById('nuevo-minimo').value;
    await request('/api/cursos', {
      method: 'POST',
      body: JSON.stringify({
        nombre: document.getElementById('nuevo-nombre').value,
        capacidad,
        minimo_apertura: minimo === '' ? null : Number(minimo),
      }),
    });
    show('Curso creado. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}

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

async function darBaja() {
  try {
    await request(`/api/inscripciones/${document.getElementById('baja-inscripcion-id').value}/baja`, {
      method: 'POST',
      body: JSON.stringify({ motivo: document.getElementById('baja-motivo').value }),
    });
    show('Baja registrada. Recargando…');
    location.reload();
  } catch (e) { show(e.message, true); }
}
