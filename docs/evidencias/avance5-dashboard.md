# Evidencia Sprint 5 — Dashboard y experiencia de usuario

**Fecha:** 20/12/2026  
**Entorno:** Docker Compose (Laravel 13 / PHP 8.4 + PostgreSQL 18.7)

## 1. Diseño unificado

Se reescribió `resources/views/layouts/app.blade.php` como un único sistema visual oscuro: fondo con degradados radiales y retícula, barra superior translúcida, tarjetas con borde luminoso y sombra, tipografía, botones, campos, tablas, listas y badges con los mismos tokens de color en ambas vistas.

## 2. Cuadros estadísticos

Vista gestor: 8 KPIs calculados en el front a partir de `/api/cursos` y `/api/resumen`.

| Cuadro | Origen |
|---|---|
| Cursos en alerta | `resumen.cursos_en_alerta` |
| Brecha total | `resumen.brecha_total_plazas` |
| Tasa de ocupación | `ocupadas / capacidad` |
| Plazas ocupadas | `resumen.total_ocupadas` |
| Cupos disponibles | Suma de `cupos_disponibles` |
| Total de cursos | `resumen.total_cursos` |
| Bajas registradas | Suma de `bajas` |
| Umbral configurado | Cursos con `minimo_apertura` no nulo |

Se añadió un anillo de ocupación con `conic-gradient`, un listado de alertas y un listado de estado por curso. Las tablas incorporan barras de progreso de ocupación.

Vista estudiante: 4 KPIs (inscripciones vigentes, cursos disponibles, cupos libres y cursos en alerta) y una lista de cursos con cupo.

## 3. Botones y listas

Un solo botón por formulario, con cambio de etiqueta en edición (`Registrar curso` → `Guardar cambios`, `Agregar estudiante` → `Guardar cambios`) y `Cancelar` visible solo al editar. Misma familia `.btn`, `.btn-primary`, `.btn-danger` en toda la interfaz.

## 4. Cambio de actor

Se eliminó el `onchange="this.form.submit()"` del selector. Ahora la selección **no dispara nada**: el cambio ocurre solo cuando se presiona el botón **Actuar como**, que envía `GET /estudiante?cedula=…`.

## 5. Textos retirados

Se quitaron los avisos explicativos del proyecto que veía el usuario (`nota` sobre Saldo–Umbral–Alerta, texto de simulación sin contraseña y subtítulo `SIS-0321` de la cabecera). También se eliminaron comentarios de código en `routes/web.php` y en `public/js/academia.js`.

## 6. Verificación

```text
GET /gestor                          => 200, 8 KPIs, anillo y listas presentes
GET /estudiante?cedula=1000003       => 200, sin onchange, botón "Actuar como" presente
Textos "class=nota" / "SIS-0321"     => ausentes
Tiempos: /gestor 0.11 s, /estudiante 0.08 s
```

Nota: al hacer `docker compose up -d --build` se recrea el contenedor `app` y el entrypoint vuelve a cargar el dataset dorado. Para conservar datos de prueba, no reconstruir la imagen mientras se está probando; para volver al estado canónico: `docker compose exec -T app php artisan db:seed --force`.
