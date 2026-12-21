# Contenido para armar tu tablero Trello - P-01 Academia Técnica

Copia y pega esto en tu tablero Trello (trello.com).

---

## Paso 1: Crear el tablero

- Nombre: **"P-01 Academia Técnica - Cupos y Apertura de Cursos"**
- Fondo: color claro (opcional)

---

## Paso 2: Crear las 6 listas (en este orden, izquierda a derecha)

| # | Nombre de la lista | Propósito |
|---|---|---|
| 1 | **Product Backlog** | Todas las historias H1-H8 pendientes |
| 2 | **Sprint Backlog** | Tareas comprometidas del Sprint 1 (H1-H4) |
| 3 | **Por hacer** | Tareas del sprint que aún no se inician |
| 4 | **En progreso** | Tarea que estás desarrollando ahora (solo una a la vez) |
| 5 | **Hecho / Revisado** | Tareas terminadas y verificadas contra la BD real |
| 6 | **Bloqueado** | Tareas con impedimento (opcional) |

---

## Paso 3: Crear etiquetas (Labels)

| Etiqueta | Color | Uso |
|---|---|---|
| H1 | Verde | Historia H1 - Registrar maestro |
| H2 | Azul | Historia H2 - Inscribir + cupo lleno |
| H3 | Naranja | Historia H3 - Baja + rechazo duplicado |
| H4 | Rojo | Historia H4 - Saldo derivado |
| H5-H8 | Gris | Historias del Sprint 2 (futuras) |
| Alta prioridad | Amarillo | Prioridad Alta |
| Media prioridad | Morado | Prioridad Media |
| BD / SQL | Azul claro | Tareas de base de datos |
| Backend / API | Verde claro | Tareas de Laravel/PHP |
| Frontend / UI | Naranja claro | Tareas de Blade/HTML/JS |
| Pruebas | Rojo claro | Tareas de QA/manuales |

---

## Paso 4: Tarjetas del Product Backlog

Crea una tarjeta por cada historia en la lista **"Product Backlog"**. En la descripción de cada tarjeta, pega el criterio de aceptación (Dado/Cuando/Entonces).

| Tarjeta | Etiquetas | Descripción sugerida (criterio de aceptación) |
|---|---|---|
| H1 - Registrar maestro de cursos | H1, Alta prioridad | **Dado** que ingreso un nombre único y capacidad > 0, **cuando** guardo el curso, **entonces** el curso se crea. **Dado** que el nombre ya existe, **cuando** intento crear otro igual, **entonces** el sistema rechaza con mensaje claro y no crea duplicado. |
| H2 - Inscribir estudiante + rechazo cupo lleno | H2, Alta prioridad | **Dado** un curso con cupo disponible, **cuando** registro una inscripción, **entonces** las plazas ocupadas aumentan en 1. **Dado** que el curso está lleno (`ocupadas = capacidad`), **cuando** intento inscribir, **entonces** el sistema rechaza (409) y el saldo no cambia. |
| H3 - Dar de baja inscripción | H3, Alta prioridad | **Dado** una inscripción activa, **cuando** registro la baja, **entonces** las plazas ocupadas disminuyen en 1. **Dado** una inscripción que ya tiene baja, **cuando** intento dar de baja otra vez, **entonces** el sistema rechaza (409) y el saldo no cambia. |
| H4 - Consultar ocupación derivada | H4, Alta prioridad | **Dado** inscripciones y bajas registradas, **cuando** consulto la ocupación, **entonces** el sistema muestra `ocupadas = inscripciones - bajas` (derivado, nunca almacenado). **Dado** un curso sin inscripciones, **cuando** consulto, **entonces** la ocupación es 0 (no error). |
| H5 - Configurar mínimo de apertura | H5-H8, Media prioridad | **Dado** un curso existente, **cuando** ingreso un mínimo válido (>=0 y <= capacidad) o NULL, **entonces** el sistema lo guarda. **Dado** un mínimo inválido, **cuando** intento guardar, **entonces** el sistema rechaza. |
| H6 - Consultar alertas con brecha | H5-H8, Media prioridad | **Dado** cursos con saldo y mínimo, **cuando** consulto alertas, **entonces** solo aparecen cursos con `ocupadas < minimo_apertura` y su brecha. La igualdad y NULL no generan alerta (RN-04/RN-05). |
| H7 - Panel ordenado por brecha | H5-H8, Media prioridad | **Dado** varias alertas, **cuando** abro el panel, **entonces** los cursos se ordenan por brecha DESC y luego por nombre. |
| H8 - Resumen pregunta base | H5-H8, Media prioridad | **Dado** el estado actual de cursos, **cuando** veo el resumen, **entonces** se muestra el número de cursos en alerta y la brecha total, respondiendo: "¿Qué cursos necesitan difusión HOY para asegurar su apertura?". |

---

## Paso 5: Tarjetas del Sprint Backlog

En la lista **"Sprint Backlog"**, crea las 7 tareas del Sprint 1:

| Tarjeta | Historia | Etiquetas | Estimación |
|---|---|---|---|
| Diseñar esquema curso, inscripcion, baja y restricciones | H1-H4 | BD / SQL, Alta | 2 h |
| Crear vista v_ocupacion (saldo derivado) | H4 | BD / SQL, Alta | 1 h |
| Implementar registro de curso + validación duplicado | H1 | Backend / API, Alta | 2 h |
| Implementar inscripción con transacción + rechazo cupo lleno | H2 | Backend / API, Alta | 3 h |
| Implementar baja con transacción + rechazo baja duplicada | H3 | Backend / API, Alta | 3 h |
| Construir pantalla panel/detalle y mensajes de error | H1-H4 | Frontend / UI, Alta | 2 h |
| Ejecutar pruebas manuales dataset dorado y casos borde | H1-H4 | Pruebas, Alta | 1 h |

**Total:** 14 h

En cada tarjeta, agrega un **checklist** con los pasos de la tarea y marca a medida que avances.

---

## Paso 6: Mover tarjetas según el estado

Durante el sprint, mueve las tarjetas de izquierda a derecha:

1. **Sprint Backlog → Por hacer**: cuando vas a empezar la tarea.
2. **Por hacer → En progreso**: cuando estás trabajando en ella (usa solo una tarjeta a la vez aquí).
3. **En progreso → Hecho / Revisado**: cuando terminaste y verificaste contra la BD real.

---

## Paso 7: Qué mover para H5-H8 (Sprint 2)

Como ya terminaste H1-H4 (Sprint 1), ahora mueve las historias H5-H8:

1. En la lista **Product Backlog**, las tarjetas H5, H6, H7, H8 ya están creadas (Paso 4).
2. Muévelas a la lista **Sprint Backlog** (o **Por hacer**) del Sprint 2.
3. Agrega las etiquetas **H5-H8** y **Media prioridad** a cada una.
4. Fechas del Sprint 2: inicio **15/12/2026**, fin **21/12/2026** (ajusta según tu calendario).

---

## Paso 8: Fechas y miembros

- Fecha de inicio Sprint 1: **08/12/2026**
- Fecha de fin Sprint 1: **14/12/2026**
- Fecha de inicio Sprint 2: **15/12/2026**
- Fecha de fin Sprint 2: **21/12/2026**
- En cada tarjeta, agrega fecha de vencimiento estimada.

---

## Paso 9: Evidencias para presentar al docente

Toma capturas de pantalla de:

1. El tablero Trello completo (todas las 6 listas).
2. La lista **"Hecho / Revisado"** con las tareas movidas.
3. Las tarjetas con los checklists marcados.
4. Las tarjetas H5-H8 en Sprint Backlog / Por hacer (Sprint 2).

Guarda esas capturas en `docs/evidencias/`.

---

## Resumen rápido

| Elemento | Origen |
|---|---|
| Historias H1-H8 | `docs/scrum/product-backlog.md` |
| Tareas Sprint 1 | `docs/scrum/sprint-1/planificacion.md` |
| Tareas Sprint 2 (H5-H8) | `docs/scrum/sprint-2/planificacion.md` |
| Guía original Trello | `docs/scrum/guia-trello.md` |
| Fechas Sprint 1 | 08/12/2026 - 14/12/2026 |
| Fechas Sprint 2 | 15/12/2026 - 21/12/2026 |
