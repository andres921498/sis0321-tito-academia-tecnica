# SIS-0321 · Proyecto Individual — Academia Técnica

Sistema de información de apoyo a la decisión basado en el patrón **Saldo–Umbral–Alerta (SUA)**.

**Pregunta de negocio:** *¿Qué cursos necesitan difusión HOY para asegurar su apertura?*

**Actores:** Coordinador Académico (gestor) y Estudiante. No hay login completo: el cambio de actor es una simulación para demostración.

## Stack

- Laravel 13 (PHP 8.4 dentro del contenedor)
- PostgreSQL 18.7
- Docker Compose

## Ejecución rápida

No necesitas PHP, Composer ni PostgreSQL instalados en tu máquina; solo Docker con Compose.

```bash
git clone <URL_DE_TU_REPOSITORIO>.git
cd sis0321-tito-academia-tecnica
docker compose up -d --build
```

El contenedor `app`:

1. Copia `.env.example` a `.env` si no existe.
2. Genera `APP_KEY`.
3. Espera a que PostgreSQL esté sano.
4. Ejecuta `php artisan migrate --force`.
5. Carga el dataset dorado con `php artisan db:seed --force` solo si no hay estudiantes; si ya hay datos, los conserva.
6. Inicia Laravel en `http://127.0.0.1:8080`.

Verificar:

```bash
docker compose ps
curl http://127.0.0.1:8080/salud
curl http://127.0.0.1:8080/api/resumen
```

> **Rendimiento:** el código se copia dentro de la imagen (sin montar `.:/app`) para que `vendor/` no se lea desde el sistema de archivos de Windows, y `PHP_CLI_SERVER_WORKERS=4` permite varias peticiones simultáneas. Después de cambiar código, ejecuta `docker compose up -d --build`; el entrypoint conserva los datos existentes y solo siembra cuando la base está vacía.

## Vistas web (sin login)

| Vista | URL | Qué permite |
|---|---|---|
| Gestor Académico | <http://127.0.0.1:8080/> o `/gestor` | Resumen H8, ocupación, alertas, CRUD de cursos, CRUD de estudiantes, inscripciones y bajas; navegación por tarjetas de sección, filtros de búsqueda, ordenamiento por columnas y exportar CSV por tabla |
| Estudiante | <http://127.0.0.1:8080/estudiante> | Elegir estudiante con “Actuar como”, ver sus inscripciones, inscribirse; filtros de búsqueda en mis inscripciones |

El selector de estudiante usa un parámetro en la URL (`/estudiante?cedula=1000001`), por lo que cambiar de actor es una sola petición GET. El estudiante **no registra bajas**: solo consulta su estado y se inscribe; las bajas son exclusivas del gestor.

## Endpoints API

| Método | Ruta | Propósito |
|---|---|---|
| POST | `/api/cursos` | Registrar curso (H1) |
| POST | `/api/inscripciones` | Registrar inscripción usando `estudiante_cedula` (H2) |
| POST | `/api/inscripciones/{id}/baja` | Registrar baja (H3, solo gestor) |
| GET | `/api/cursos` | Ocupación derivada por curso (H4) |
| PATCH | `/api/cursos/{id}/minimo` | Configurar umbral de apertura (H5) |
| GET | `/api/alertas` | Alertas con brecha; igualdad y NULL no alertan (H6) |
| GET | `/` y `/api/resumen` | Panel y resumen ordenados por brecha (H7–H8) |
| GET | `/api/estudiantes` | Listar estudiantes |
| POST | `/api/estudiantes` | Crear estudiante (`cedula`, `nombre`, `email`) |
| PATCH | `/api/estudiantes/{id}` | Editar estudiante |
| DELETE | `/api/estudiantes/{id}` | Eliminar estudiante sin inscripciones |
| PATCH | `/api/cursos/{id}` | Editar curso |
| DELETE | `/api/cursos/{id}` | Eliminar curso sin inscripciones |
| GET | `/api/inscripciones?cedula=…` | Listar inscripciones (filtrables por cédula) |
| GET | `/api/bajas` | Historial de bajas |

Los errores de negocio se devuelven como `application/problem+json` con `type`, `title`, `status` y `detail`.

## Dataset dorado

| Curso | Capacidad | Mínimo | Ocupadas | Estado | Brecha |
|---|---:|---:|---:|---|---:|
| Curso A - Excel Avanzado | 20 | 10 | 7 | ALERTA | 3 |
| Curso B - Power BI | 10 | 10 | 10 | Sin alerta (igualdad) | 0 |
| Curso C - Python Básico | 15 | — | 4 | Sin umbral | 0 |

Resultado esperado en `/api/resumen`:

```json
{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}
```

Para restaurar el dataset tras una prueba:

```bash
docker compose exec app php artisan db:seed --force
```

## Estructura (MVC)

```
app/
  Http/Controllers/        Controladores web y API
  Models/                  Curso, Estudiante, Inscripcion, Baja
  Services/AcademiaService.php   Reglas SUA y transacciones
  Exceptions/BusinessException.php
database/
  migrations/              Esquema + vistas v_ocupacion, v_alertas, v_resumen
  seeders/DatabaseSeeder.php
resources/views/
  gestor/index.blade.php   Panel del Coordinador Académico
  estudiante/index.blade.php  Vista simulada del Estudiante
  layouts/app.blade.php    Cabecera con selector de actor
public/js/academia.js      Operaciones fetch de ambas vistas
routes/                    web.php y api.php
compose.yaml               app + db
Dockerfile                 PHP 8.4 + extensiones PostgreSQL
docker/entrypoint.sh       Arranque y preparación
```

## Documentación del proyecto

- Informe UML: `docs/Informe-Modelado-UML-Academia-Tecnica.md`
- Diagramas PlantUML: `docs/models-uml/`
- Backlog y Scrum: `docs/scrum/`
- Evidencia Sprint 1: `docs/evidencias/avance1-h1-h4.md`
- Evidencia Sprint 2: `docs/evidencias/avance2-h5-h8.md`
- Evidencia Sprint 3: `docs/evidencias/avance3-vistas-crud.md`
- Evidencia Sprint 4: `docs/evidencias/avance4-ajustes-front.md`
- Evidencia Sprint 5: `docs/evidencias/avance5-dashboard.md`
- Evidencia Sprint 6: `docs/evidencias/avance6-ancho-y-seed.md`
- Evidencia Sprint 7: `docs/evidencias/avance7-combos-filtros.md`
- Evidencia Sprint 8: `docs/evidencias/avance8-exportacion-ordenamiento.md`
- Evidencia Sprint 9: `docs/evidencias/avance9-tarjetas-seccion.md`
- SQL y ERD originales: `database/sql/`
- Instrucciones del docente: `docs/instrucciones/`

## Conexión desde DBeaver

El servicio `db` publica el puerto `5432` en `localhost`. Datos de conexión:

| Campo | Valor |
|---|---|
| Host | `localhost` |
| Port | `5432` |
| Database | `academia` |
| User | `academia` |
| Password | `academia` |
| SSL | Deshabilitado |

En DBeaver: **New Database Connection → PostgreSQL → Next →** completa los campos y prueba con **Test Connection**.

## Estudiantes y cédula

La tabla `estudiante` tiene `cedula VARCHAR(20) UNIQUE`. El sistema busca al estudiante por ese dato, no por el UUID interno:

```json
POST /api/inscripciones
{ "curso_id": "...", "estudiante_cedula": "1000001" }
```

Cédulas cargadas: `1000001` a `1000010`. En el panel hay un autocompletado con `1000001 — Estudiante 1`, etc.

La baja es una operación exclusiva del gestor y no requiere `cedula`:

```json
POST /api/inscripciones/{id}/baja
{ "motivo": "Baja registrada por coordinación" }
```

## Comandos útiles

```bash
docker compose logs -f app
docker compose down          # conserva los datos
docker compose down -v       # borra el volumen PostgreSQL
docker compose exec db psql -U academia -d academia -c 'SELECT * FROM v_alertas;'
```
