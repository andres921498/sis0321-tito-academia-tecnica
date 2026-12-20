# Sprint 3 — Bitácora

- **20/12/2026** — Se migró el panel único a `resources/views/gestor/index.blade.php` y se añadió CRUD completo de `curso` y `estudiante`.
- **20/12/2026** — Se añadió `resources/views/estudiante/index.blade.php` con selector de actor por parámetro en URL; sin login ni contraseña.
- **20/12/2026** — Se ampliaron `routes/api.php` y `AcademiaService` con `GET/POST/PATCH/DELETE` de estudiantes, `PATCH/DELETE` de cursos, listado de inscripciones y bajas.
- **20/12/2026** — `darBaja()` acepta `cedula` opcional para validar propiedad desde la vista estudiante.
- **20/12/2026** — Los `POST` de creación devuelven el `id` generado para usar en edición/eliminación desde la UI.
- **20/12/2026** — Verificación y restauración del dataset dorado. Evidencia: `docs/evidencias/avance3-vistas-crud.md`.
