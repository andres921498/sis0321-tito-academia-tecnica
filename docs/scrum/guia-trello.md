# Guía para armar tu tablero Trello — Proyecto P-01 Academia Técnica

Este documento te guía paso a paso para crear tu tablero Trello usando la información real de tu proyecto (Product Backlog y Sprint Backlog de `docs/scrum/`).

---

## Paso 1: Crear el tablero

1. Inicia sesión en [trello.com](https://trello.com).
2. Crea un tablero nuevo: **"+ Crear tablero"**.
3. Nómbralo: **"P-01 Academia Técnica — Cupos y Apertura de Cursos"**.
4. Cambia el fondo a un color claro (opcional).

---

## Paso 2: Crear las listas (columnas)

Crea estas 6 listas en este orden de izquierda a derecha:

| Nombre de la lista | Propósito |
|--------------------|-----------|
| **📋 Product Backlog** | Todas las historias H1–H8 pendientes |
| **📅 Sprint Backlog** | Tareas comprometidas del Sprint 1 (H1–H4) |
| **⏳ Por hacer** | Tareas del sprint que aún no se inician |
| **🛠 En progreso** | Tarea que estás desarrollando ahora |
| **✅ Hecho / Revisado** | Tareas terminadas y verificadas |
| **🚫 Bloqueado** | Tareas con impedimento (opcional) |

---

## Paso 3: Crear etiquetas (Labels)

Crea estas etiquetas con colores para diferenciar historias:

| Etiqueta | Color | Uso |
|----------|-------|-----|
| **H1** | Verde | Historia H1 — Registrar maestro |
| **H2** | Azul | Historia H2 — Inscribir + cupo lleno |
| **H3** | Naranja | Historia H3 — Baja + rechazo duplicado |
| **H4** | Rojo | Historia H4 — Saldo derivado |
| **H5–H8** | Gris | Historias del Sprint 2 (futuras) |
| **Alta prioridad** | Amarillo | Prioridad Alta |
| **Media prioridad** | Morado | Prioridad Media |
| **BD / SQL** | Azul claro | Tareas de base de datos |
| **Backend / API** | Verde claro | Tareas de Laravel/PHP |
| **Frontend / UI** | Naranja claro | Tareas de Blade/HTML/JS |
| **Pruebas** | Rojo claro | Tareas de QA/manuales |

---

## Paso 4: Crear tarjetas del Product Backlog

En la lista **"📋 Product Backlog"**, crea una tarjeta por cada historia del `product-backlog.md`:

| Tarjeta | Etiquetas | Descripción sugerida |
|---------|-----------|---------------------|
| H1 — Registrar maestro de cursos | H1, Alta prioridad | Como coordinador, quiero registrar un curso con nombre, capacidad y mínimo opcional. |
| H2 — Inscribir estudiante + rechazo cupo lleno | H2, Alta prioridad | Como coordinador, quiero inscribir un estudiante y validar que no se exceda el cupo. |
| H3 — Dar de baja inscripción | H3, Alta prioridad | Como coordinador, quiero dar de baja y evitar doble baja. |
| H4 — Consultar ocupación derivada | H4, Alta prioridad | Como coordinador, quiero ver ocupadas = inscripciones - bajas. |
| H5 — Configurar mínimo de apertura | H5–H8, Media prioridad | Umbral configurable por curso. |
| H6 — Consultar alertas con brecha | H5–H8, Media prioridad | Cursos bajo el mínimo. |
| H7 — Panel ordenado por brecha | H5–H8, Media prioridad | Panel priorizado para difusión. |
| H8 — Resumen pregunta base | H5–H8, Media prioridad | ¿Qué cursos necesitan difusión HOY? |

En cada tarjeta, en la **descripción**, copia el criterio de aceptación (Dado/Cuando/Entonces) del `product-backlog.md`.

---

## Paso 5: Crear tarjetas del Sprint Backlog

En la lista **"📅 Sprint Backlog"**, crea las 7 tareas del `sprint-1/planificacion.md`:

| Tarjeta | Historia | Etiquetas | Estimación |
|---------|----------|-----------|------------|
| Diseñar esquema curso, inscripcion, baja y restricciones | H1–H4 | BD / SQL, Alta | 2 h |
| Crear vista v_ocupacion (saldo derivado) | H4 | BD / SQL, Alta | 1 h |
| Implementar registro de curso + validación duplicado | H1 | Backend / API, Alta | 2 h |
| Implementar inscripción con transacción + FOR UPDATE + rechazo cupo lleno | H2 | Backend / API, Alta | 3 h |
| Implementar baja con transacción + rechazo baja duplicada | H3 | Backend / API, Alta | 3 h |
| Construir pantalla panel/detalle y mensajes de error | H1–H4 | Frontend / UI, Alta | 2 h |
| Ejecutar pruebas manuales dataset dorado y casos borde | H1–H4 | Pruebas, Alta | 1 h |

**Total:** 14 h

En cada tarjeta, agrega un **checklist** con los pasos de la tarea y marca a medida que avances.

---

## Paso 6: Mover tarjetas según el estado

Durante el sprint, mueve las tarjetas de izquierda a derecha:

1. **📅 Sprint Backlog** → **⏳ Por hacer**: cuando vas a empezar la tarea.
2. **⏳ Por hacer** → **🛠 En progreso**: cuando estás trabajando en ella (usa solo una tarjeta a la vez aquí).
3. **🛠 En progreso** → **✅ Hecho / Revisado**: cuando terminaste y verificaste contra la BD real.

---

## Paso 7: Agregar fechas y miembros

- Asigna la fecha de inicio: **08/12/2026**
- Asigna la fecha de fin del sprint: **14/12/2026**
- En cada tarjeta, puedes agregar fecha de vencimiento estimada.

---

## Paso 8: Evidencias para tu avance

Para presentar el avance al docente, toma capturas de pantalla de:

1. El tablero Trello completo (todas las listas).
2. La lista **"✅ Hecho / Revisado"** con las 7 tareas movidas.
3. Las tarjetas con los checklists marcados.

Guarda esas capturas en `docs/evidencias/`.

---

## Resumen rápido

| Elemento | Origen en tu proyecto |
|----------|----------------------|
| Historias H1–H8 | `docs/scrum/product-backlog.md` |
| Tareas del Sprint 1 | `docs/scrum/sprint-1/planificacion.md` |
| Fechas del sprint | 08/12/2026 – 14/12/2026 |
| Sprint Goal | Corte vertical H1–H4 |
| Capacidad | ~10 horas efectivas |

---

**Tip:** Si tu docente pide ver el tablero, solo comparte el enlace público de Trello o muestra las capturas en tu informe de avance.
