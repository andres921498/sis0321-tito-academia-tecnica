# Sprint 2 — Planificación

**Objetivo del sprint:** cerrar el corte vertical SUA con las reglas de decisión H5–H8 y dejar el sistema ejecutable por Docker Compose.

| ID | Historia | Estimación (h) | Estado |
|---|---|---:|---|
| H5 | Configurar mínimo de apertura por curso | 3 | Done |
| H6 | Consultar alertas con brecha (igualdad y NULL no alertan) | 4 | Done |
| H7 | Panel ordenado por brecha DESC y nombre | 3 | Done |
| H8 | Resumen que responde la pregunta base | 2 | Done |

**Total:** 12 h planificadas / 12 h completadas.

## Definition of Done aplicada

- Criterios Dado/Cuando/Entonces ejecutados contra PostgreSQL real.
- Sin secretos: `.env` ignorado; `.env.example` sin credenciales sensibles.
- Migraciones y seeder idempotentes en el arranque del contenedor.
- Evidencia registrada en `docs/evidencias/avance2-h5-h8.md`.
