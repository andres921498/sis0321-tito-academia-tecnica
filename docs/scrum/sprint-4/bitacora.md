# Sprint 4 — Bitácora

- **20/12/2026** — Aclaración del profesor: el estudiante **no** puede darse de baja. Se eliminó esa acción de su vista y se simplificó `AcademiaService::darBaja()` quitando el parámetro `cedula`.
- **20/12/2026** — Se eliminaron las rutas `/estudiante/actuar` y `/estudiante/salir`; el actor ahora cambia con `GET /estudiante?cedula=…` (una sola petición, sin CSRF ni sesión).
- **20/12/2026** — Se unificaron los botones: un solo `Registrar curso` / `Agregar estudiante` que pasa a `Guardar cambios` en edición; `Cancelar edición` aparece solo al editar.
- **20/12/2026** — Se reescribió `public/js/academia.js` con `Promise.all`, re-render de tablas y notificaciones `toast` sin recargar la página.
- **20/12/2026** — Se diagnosticó la lentitud (montaje `.:/app` sobre Windows): se quitó el volumen, se copió el código a la imagen, se instalaron `pcntl`/`posix` y se activaron 4 workers. Tiempos: `/` 8.2 s → 0.6 s; `/api/resumen` 2.8 s → 0.04 s.
- **20/12/2026** — Se corrigió `chown -R www-data:www-data /app` para evitar `Permission denied` al copiar `.env` en el entrypoint.
- **20/12/2026** — Verificación final y restauración del dataset dorado. Evidencia: `docs/evidencias/avance4-ajustes-front.md`.
