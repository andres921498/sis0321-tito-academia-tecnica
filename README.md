# SIS-0321 Academia Técnica: cupos y apertura de cursos

Sistema de información de apoyo a la decisión basado en el patrón **Saldo-Umbral-Alerta (SUA)**. Laravel 13 sobre PHP 8.4 y PostgreSQL 18.7, ambos en Docker Compose. Los datos de ejemplo son ficticios.

## 1. Datos generales del proyecto

| Dato | Detalle |
| --- | --- |
| **Nombre** | Academia Técnica - cupos y apertura de cursos |
| **Código de curso** | SIS-0321 |
| **Tipo de proyecto** | Proyecto individual |
| **Caso de negocio** | Apoyo a la decisión para saber qué cursos necesitan difusión hoy para asegurar su apertura |
| **Solución** | `sis0321-tito-academia-tecnica` |
| **Arquitectura** | MVC (Modelo-Vista-Controlador), Laravel 13 |
| **Backend** | Laravel 13 sobre PHP 8.4 |
| **Base de datos** | PostgreSQL 18.7-trixie |
| **Acceso a datos** | Eloquent / Query Builder y vistas SQL |
| **Contenedores** | Docker y Docker Compose |
| **Documentación** | Diagrama UML en `docs/Informe-Modelado-UML-Academia-Tecnica.md`, fuentes PlantUML en `docs/models-uml` |

## 2. Objetivo general

Implementar un sistema que permita a un coordinador académico registrar cursos, inscribir estudiantes, dar de bajas inscripciones y saber en todo momento qué cursos están por debajo del mínimo de inscritos (necesitan difusión para poder abrirse), aplicando el patrón Saldo-Umbral-Alerta (SUA) donde el saldo se deriva de los eventos y nunca se almacena directamente.

## 3. Objetivos específicos

1. **Modelar el dominio académico.** Representar cursos, estudiantes, inscripciones y bajas, junto con las reglas de negocio (cálculo de ocupadas = inscripciones - bajas, umbral de apertura y alerta estricta).
2. **Definir los casos de uso y el contrato de persistencia.** Centralizar las operaciones académicas en un servicio de dominio (`AcademiaService`) que desacople la lógica de PostgreSQL.
3. **Implementar la persistencia en PostgreSQL.** Resolver el cálculo de existencias y el registro de inscripciones y bajas con transacciones y bloqueo de fila para evitar condiciones de carrera.
4. **Exponer la API HTTP y vistas web.** Publicar los endpoints de consulta y escritura con validación de entrada y respuestas de error estandarizadas (`application/problem+json`).
5. **Preparar el esquema y los datos de ejemplo.** Crear las tablas, restricciones, vistas SQL (`v_ocupacion`, `v_alertas`, `v_resumen`) y cargar una semilla que permita reproducir el primer caso funcional.
6. **Contenerizar y documentar la solución.** Ejecutar la aplicación y la base de datos con Docker Compose y dejar evidencia del diseño en el README, el informe UML y los diagramas.

## 4. Desarrollo por proyecto

La solución se organiza siguiendo MVC dentro de `sis0321-tito-academia-tecnica/`:

```
sis0321-tito-academia-tecnica/
├── compose.yaml
├── Dockerfile
├── database/
│   ├── migrations/          # Esquema + vistas v_ocupacion, v_alertas, v_resumen
│   ├── seeders/             # DatabaseSeeder (dataset dorado, solo si vacío)
│   └── sql/                 # SQL y ERD originales
├── docs/
│   ├── Informe-Modelado-UML-Academia-Tecnica.md
│   ├── plantilla-proyecto.md
│   ├── guia-mcp-trello.md
│   ├── models-uml/          # Fuentes PlantUML (01 a 09)
│   ├── scrum/               # Product backlog, sprints 1-9, guía Trello
│   ├── evidencias/          # Avance 1 a 9
│   └── instrucciones/       # Docs del docente
├── app/
│   ├── Http/Controllers/    # Controladores web y API
│   ├── Models/              # Curso, Estudiante, Inscripcion, Baja
│   ├── Services/AcademiaService.php   # Reglas SUA y transacciones
│   └── Exceptions/BusinessException.php
├── resources/views/
│   ├── gestor/index.blade.php   # Panel del Coordinador Académico
│   ├── estudiante/index.blade.php # Vista simulada del Estudiante
│   └── layouts/app.blade.php    # Layout oscuro futurista
├── public/js/academia.js        # Operaciones fetch + dropdowns custom
├── routes/
│   ├── web.php
│   └── api.php
└── docker/
    └── entrypoint.sh            # Arranque y preparación (seed solo si vacío)
```

### 4.1. Capa de dominio (Models + AcademiaService)

Contiene el modelo del negocio sin dependencia de la interfaz HTTP ni de detalles de infraestructura.

- `Curso`: id (UUID), nombre (único), capacidad, `minimo_apertura` (opcional/NULL).
- `Estudiante`: id (UUID interno), `cedula` (`VARCHAR(20) UNIQUE`, clave pública memorable), nombre, email.
- `Inscripcion`: id, `curso_id`, `estudiante_id`, `fecha_inscripcion` — evento que **suma** al saldo.
- `Baja`: id, `inscripcion_id`, `fecha_baja`, `motivo` — evento que **resta** del saldo.
- `AcademiaService`: implementa los casos de uso SUA (registrar curso, inscribir, dar de baja, configurar mínimo, consultar ocupación, alertas y resumen) dentro de transacciones con bloqueo `FOR UPDATE`.

**Reglas de negocio (RN-01 a RN-05):**
- **RN-01 Saldo derivado:** `ocupadas = inscripciones - bajas`. Nunca se almacena ni se edita a mano.
- **RN-02 Rechazo:** operación inválida se rechaza con mensaje claro y no altera el saldo.
- **RN-03 Cantidad válida:** cantidades mayores a cero; sin fechas imposibles.
- **RN-04 Alerta estricta:** igualdad (`ocupadas == mínimo`) no alerta.
- **RN-05 Sin umbral, sin alerta:** `minimo_apertura = NULL` no genera alerta.

**Desarrollo:** define los tipos y las reglas centrales del sistema; cualquier capa superior las reutiliza sin duplicarlas.

### 4.2. Capa de presentación (Controladores + Vistas Blade)

Expone la funcionalidad por HTTP y por vistas web, y compone las capas.

- `CursoController`, `EstudianteController`: traducen las peticiones HTTP al servicio de dominio.
- Vistas Blade: gestor (panel con KPIs, tarjetas de sección, CRUD, filtros, ordenamiento, exportar CSV) y estudiante (selector de actor, mis inscripciones, inscribirme en curso).
- `public/js/academia.js`: operaciones `fetch` + re-render + toast, dropdowns custom con estilo oscuro futurista (sin selects nativos del navegador).
- Los errores de negocio se devuelven como `application/problem+json` con `type`, `title`, `status` y `detail`.

| Método y ruta | Resultado |
| --- | --- |
| GET / | Panel del gestor (resumen H8, ocupación, alertas) |
| GET /gestor | Panel del gestor |
| GET /estudiante?cedula=1000003 | Vista simulada del estudiante |
| GET /salud | Estado y versión real de PostgreSQL |
| GET /api/cursos | Ocupación derivada por curso (H4) |
| POST /api/cursos | Registrar curso (H1) |
| PATCH /api/cursos/{id} | Editar curso |
| DELETE /api/cursos/{id} | Eliminar curso sin inscripciones |
| PATCH /api/cursos/{id}/minimo | Configurar umbral de apertura (H5) |
| GET /api/alertas | Alertas con brecha (H6) |
| GET /api/resumen | Panel y resumen ordenados por brecha (H7-H8) |
| POST /api/inscripciones | Registrar inscripción usando `estudiante_cedula` (H2) |
| POST /api/inscripciones/{id}/baja | Registrar baja (H3, solo gestor) |
| GET /api/inscripciones?cedula=... | Listar inscripciones |
| GET /api/bajas | Historial de bajas |
| GET /api/estudiantes | Listar estudiantes |
| POST /api/estudiantes | Crear estudiante |
| PATCH /api/estudiantes/{id} | Editar estudiante |
| DELETE /api/estudiantes/{id} | Eliminar estudiante sin inscripciones |

### 4.3. Base de datos

`database/migrations/` crea las tablas `curso`, `estudiante`, `inscripcion` y `baja` con sus restricciones y claves foráneas, además de las vistas SQL `v_ocupacion`, `v_alertas` y `v_resumen`. `database/seeders/DatabaseSeeder.php` carga el dataset dorado **solo cuando la tabla `estudiante` tiene 0 filas**, preservando cualquier dato de usuario existente.

### 4.4. compose.yaml, Dockerfile y docs

- `Dockerfile`: compila PHP 8.4 con extensiones PostgreSQL, `pcntl`/`posix`, `PHP_CLI_SERVER_WORKERS=4`, y `chown -R www-data:www-data /app`.
- `compose.yaml`: define los servicios `app` (puerto 8080) y `db` (puerto 5432 expuesto para DBeaver), y espera una base sana antes de arrancar la app.
- `docs/`: reúne el informe UML, la plantilla de proyecto, la guía MCP de Trello, los diagramas PlantUML, el backlog Scrum, las evidencias de sprint y las instrucciones del docente.

## 5. Arrancar

Abre una terminal en la carpeta que contiene **compose.yaml** y **Dockerfile**. Con Docker Desktop iniciado, ejecuta:

```bash
docker compose up -d --build
docker compose ps
```

La primera ejecución construye la imagen y espera a que PostgreSQL esté sano. La aplicación escucha en [http://127.0.0.1:8080](http://127.0.0.1:8080) y PostgreSQL queda publicado en `localhost:5432` para DBeaver.

Verificar:

```bash
curl http://127.0.0.1:8080/salud
curl http://127.0.0.1:8080/api/resumen
```

Resultado esperado de `/api/resumen`:

```json
{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}
```

> **Rendimiento:** el código se copia dentro de la imagen (sin montar `.:/app`) para que `vendor/` no se lea desde el sistema de archivos de Windows, y `PHP_CLI_SERVER_WORKERS=4` permite varias peticiones simultáneas. Después de cambiar código, ejecuta `docker compose up -d --build`; el entrypoint conserva los datos existentes y solo siembra cuando la base está vacía.

## 6. Primer caso funcional

En un volumen nuevo, el dataset dorado tiene:

| Curso | Capacidad | Mínimo | Inscripciones | Bajas | Ocupadas | Alerta | Brecha |
| --- | --- | --- | --- | --- | --- | --- | --- |
| Curso A - Excel Avanzado | 20 | 10 | 7 | 0 | 7 | **SÍ** | 3 |
| Curso B - Power BI | 10 | 10 | 10 | 0 | 10 | NO (igualdad) | 0 |
| Curso C - Python Básico | 15 | NULL | 4 | 0 | 4 | NO (sin umbral) | 0 |

Ejecuta en PowerShell:

```powershell
$base = 'http://127.0.0.1:8080'
# Ver el resumen (responde la pregunta base H8)
Invoke-RestMethod "$base/api/resumen" | ConvertTo-Json
# Ver los cursos con ocupación (H4)
Invoke-RestMethod "$base/api/cursos" | ConvertTo-Json -Depth 5
# Ver las alertas (H6)
Invoke-RestMethod "$base/api/alertas" | ConvertTo-Json -Depth 5
```

Resultado esperado: **1 curso en alerta (Curso A), brecha total de 3 plazas**. Curso B (`10 = 10`) y Curso C (`mínimo = NULL`) no aparecen en alertas: se cumple RN-04 y RN-05.

Para detener los servicios y conservar los datos, usa `docker compose down`. El volumen es propio del proyecto Compose.

## 7. Vistas web (sin login)

| Vista | URL | Qué permite |
| --- | --- | --- |
| Gestor Académico | `http://127.0.0.1:8080/gestor` | Resumen H8, ocupación, alertas, CRUD de cursos, CRUD de estudiantes, inscripciones y bajas; navegación por tarjetas de sección, filtros de búsqueda, ordenamiento por columnas y exportar CSV por tabla |
| Estudiante | `http://127.0.0.1:8080/estudiante?cedula=1000003` | Elegir estudiante con "Actuar como", ver sus inscripciones, inscribirse en un curso; filtros en mis inscripciones |

El selector de estudiante usa un parámetro en la URL (`/estudiante?cedula=1000001`), por lo que cambiar de actor es una sola petición GET. El **estudiante no registra bajas**: solo consulta su estado y se inscribe; las bajas son exclusivas del gestor.

## 8. Estudiantes y cédula

La tabla `estudiante` tiene `cedula VARCHAR(20) UNIQUE`. El sistema busca al estudiante por ese dato, no por el UUID interno:

```json
POST /api/inscripciones
{ "curso_id": "...", "estudiante_cedula": "1000001" }
```

Cédulas cargadas: `1000001` a `1000010`. En el panel hay un desplegable con `1000001 — Estudiante 1`, etc.

La baja es una operación exclusiva del gestor y no requiere `cedula`:

```json
POST /api/inscripciones/{id}/baja
{ "motivo": "Baja registrada por coordinación" }
```

## 9. Conexión desde DBeaver

El servicio `db` publica el puerto `5432` en `localhost`. Datos de conexión:

| Campo | Valor |
| --- | --- |
| Host | `localhost` |
| Port | `5432` |
| Database | `academia` |
| User | `academia` |
| Password | `academia` |
| SSL | Deshabilitado |

En DBeaver: **New Database Connection → PostgreSQL → Next →** completa los campos y prueba con **Test Connection**.

## 10. Comandos útiles

```bash
docker compose logs -f app
docker compose down          # conserva los datos
docker compose down -v       # borra el volumen PostgreSQL
docker compose exec app php artisan db:seed --force   # restaura dataset dorado (solo si vacío)
docker compose exec db psql -U academia -d academia -c 'SELECT * FROM v_alertas;'
```

## 11. Documentación del proyecto

- Informe UML: `docs/Informe-Modelado-UML-Academia-Tecnica.md`
- Plantilla de proyecto y Trello: `docs/plantilla-proyecto.md`
- Guía MCP de Trello: `docs/guia-mcp-trello.md`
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

## 12. Enlaces del estudiante

| Elemento | Enlace |
| --- | --- |
| **Video de sustentación (YouTube)** | https://youtu.be/KAdvWUkmsok |
| **Tablero Trello** | https://trello.com/invite/b/6b20897ac16ffe991e090c18/ATTI251fa63e831cc4d0439048219beb11537AABF21A/p-01-academia-tecnica-cupos-y-apertura-de-cursos |
| **Repositorio GitHub** | https://github.com/andres921498/sis0321-tito-academia-tecnica |

