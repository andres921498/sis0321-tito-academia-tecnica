# Evidencia Sprint 4 — Ajustes de front y rendimiento

**Fecha:** 20/12/2026  
**Entorno:** Docker Compose (Laravel 13 / PHP 8.4 + PostgreSQL 18.7)

## 1. Aclaración funcional

La **baja no la registra el estudiante**. Se retiró el botón y la función `darBaja()` de `resources/views/estudiante/index.blade.php` y de `public/js/academia.js` en la vista estudiante. Ahora:

| Actor | Inscribirse | Dar de baja |
|---|---|---|
| Gestor | Sí | Sí (único actor que lo hace) |
| Estudiante | Sí | No; solo consulta el estado de sus inscripciones |

`POST /api/inscripciones/{id}/baja` ya no acepta `cedula`; el servicio `darBaja()` quedó con firma `(string $inscripcionId, string $motivo)`.

## 2. Botones redundantes

En el gestor existían `Registrar curso` y `Nuevo` con el mismo propósito aparente. Se unificaron:

- Un único botón `#btn-curso`: dice **“Registrar curso”** al crear y **“Guardar cambios”** al editar.
- Un único botón `#btn-estudiante`: dice **“Agregar estudiante”** al crear y **“Guardar cambios”** al editar.
- El botón **“Cancelar edición”** solo aparece durante la edición; al guardar o cancelar se limpia el formulario.

Igual criterio para cursos y estudiantes. Ya no hay botones duplicados.

## 3. Interacción inmediata

Se reemplazó la recarga completa de página por `fetch` + re-render de tablas:

- `cargarDatos()` obtiene todo en paralelo (`Promise.all`) y actualiza resumen, cursos, alertas, estudiantes, inscripciones y bajas.
- Cada operación (alta, edición, borrado, inscripción, baja) llama a `cargarDatos()` al terminar y muestra un `toast` de éxito o error.
- Las tablas se reconstruyen con datos del servidor sin `location.reload()`.

## 4. Cambio de rol sin “vueltas”

Antes: `POST /estudiante/actuar` con token CSRF + cookie de sesión + `GET /estudiante/salir`.

Ahora: un solo `GET /estudiante?cedula=1000003`. El `<select>` usa `onchange="this.form.submit()"`. Se eliminaron las rutas `/estudiante/actuar` y `/estudiante/salir` y el middleware de sesión ya no intervene.

## 5. Rendimiento

**Causa:** el contenedor montaba `.:/app` desde Windows; PHP leía `vendor/`, vistas y caché por el filesystem de Windows (montaje 9p), con medidas de **8.2 s** en `/` y **3.5 s** en `/estudiante`.

**Solución:**

1. Se quitó el volumen `.:/app` de `compose.yaml`; el código se copia dentro de la imagen (`COPY . .`).
2. Se instalaron `pcntl` y `posix` y se fijó `PHP_CLI_SERVER_WORKERS=4` para atender peticiones simultáneas.
3. Se ajustó `chown -R www-data:www-data /app` para que el entrypoint copie `.env` sin error de permisos.

**Medidas después del cambio:**

```text
GET /                          => 0.61 s (200)
GET /estudiante?cedula=1000003 => 0.06 s (200)
GET /api/resumen               => 0.04 s (200)
```

> **Nota para el usuario:** al cambiar código ahora hay que ejecutar `docker compose up -d --build` para reconstruir la imagen.

## 6. Verificación

```text
Vista estudiante contiene "darBaja"          => No
Vista estudiante contiene "Dar de baja"      => No
Vista estudiante con cédula 1000003 activa   => Sí
Rutas /estudiante/actuar y /salir            => No existen
Gestor: botones id="btn-curso"               => 1
Gestor: texto "Nuevo"                        => No
POST baja sin cedula (gestor)                => 204
POST baja duplicada                          => 409 baja_duplicada
```

Dataset dorado restaurado:

```json
{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}
```
