# Sprint 5 — Bitácora

- **20/12/2026** — Se rediseñó `resources/views/layouts/app.blade.php` con tema oscuro futurista y componentes compartidos por gestor y estudiante.
- **20/12/2026** — El gestor pasó a tener 8 cuadros estadísticos, anillo de ocupación, lista de alertas, lista de estados y barras de progreso por curso.
- **20/12/2026** — La vista estudiante incorporó 4 KPIs y una lista lateral de cursos con cupo.
- **20/12/2026** — Se retiró `onchange="this.form.submit()"` del selector de estudiante: el cambio espera al botón **Actuar como**.
- **20/12/2026** — Se eliminaron los bloques `nota`, el subtítulo `SIS-0321` y los comentarios de `routes/web.php` y `public/js/academia.js`.
- **20/12/2026** — Reconstrucción de la imagen y verificación: `/gestor` y `/estudiante?cedula=…` responden 200 en ~0.1 s. El entrypoint volvió a sembrar el dataset dorado.
- **20/12/2026** — Evidencia: `docs/evidencias/avance5-dashboard.md`.
