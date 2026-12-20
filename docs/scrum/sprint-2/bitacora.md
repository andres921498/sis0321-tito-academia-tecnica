# Sprint 2 — Bitácora

- **20/12/2026** — Se genera el proyecto Laravel 13 en `sis0321-tito-academia-tecnica/`.
- **20/12/2026** — Se añaden `Dockerfile` (PHP 8.4), `compose.yaml` (PostgreSQL 18.7) y `docker/entrypoint.sh`.
  - Ajuste 1: PostgreSQL 18 usa `/var/lib/postgresql` como punto de montaje, no `/var/lib/postgresql/data`.
  - Ajuste 2: Laravel 13 no expone `$table->check()`; las restricciones se agregan con `DB::statement`.
  - Ajuste 3: `v_resumen` calcula la brecha directamente desde `v_ocupacion`.
- **20/12/2026** — Se implementan modelo de dominio, servicio SUA, controladores API/web, vistas Blade y dataset dorado.
  - Ajuste 4: `BusinessException` no puede redeclarar `$code` (conflicto con `Exception::$code`); se renombra a `$errorCode`.
  - Ajuste 5: `now()` de PHP within transaction podía superar el `now()` congelado de PostgreSQL; se usa `CURRENT_TIMESTAMP`.
- **20/12/2026** — Se agregó `cedula VARCHAR(20) UNIQUE` a `estudiante` y el formulario busca por cédula (`1000001`…`1000010`).
  - Ajuste 6: `timestamp(0)` redondeaba `CURRENT_TIMESTAMP` hacia arriba y violaba `fecha <= now()`; se migró a `timestamp(6)`.
  - Ajuste 7: `db` publica `5432:5432` para conexión desde DBeaver.
- **20/12/2026** — Verificación H1–H8 y restauración del dataset dorado. Evidencia en `docs/evidencias/avance2-h5-h8.md`.
