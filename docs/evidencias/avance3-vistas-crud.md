# Evidencia Sprint 3 — Vistas por actor y CRUD

**Fecha:** 20/12/2026  
**Entorno:** Docker Compose (Laravel 13 / PHP 8.4 + PostgreSQL 18.7)

## 1. Actores simulados (sin login)

| Actor | URL | Mecanismo |
|---|---|---|
| Gestor Académico | `/` o `/gestor` | Vista por defecto, sin credenciales |
| Estudiante | `/estudiante?cedula=1000003` | Selector “Actuar como” mediante parámetro en la URL; sin sesión ni contraseña |

El cambio de actor es una sola petición GET: al elegir otra cédula se navega a `/estudiante?cedula=…`. Verificado: la vista pasó de `1000001` a `1000003`.

**Nota:** la baja desde la vista estudiante se retiró en el Sprint 4; solo el gestor registra bajas.

## 2. CRUD implementado

| Tabla | Crear | Leer | Editar | Eliminar | Observación |
|---|---|---|---|---|---|
| `curso` | `POST /api/cursos` | `GET /api/cursos` | `PATCH /api/cursos/{id}` | `DELETE /api/cursos/{id}` | No elimina si tiene inscripciones (`409 curso_con_inscripciones`) |
| `estudiante` | `POST /api/estudiantes` | `GET /api/estudiantes` | `PATCH /api/estudiantes/{id}` | `DELETE /api/estudiantes/{id}` | No elimina si tiene inscripciones (`409 estudiante_con_inscripciones`) |
| `inscripcion` | `POST /api/inscripciones` | `GET /api/inscripciones?cedula=…` | — | Baja lógica `POST …/baja` (solo gestor) | Evita duplicados activos (`409 inscripcion_duplicada`) |
| `baja` | Vía baja del gestor | `GET /api/bajas` | — | — | Historial inmutable; el estudiante no puede crearla |

## 3. Pruebas ejecutadas

```text
POST /api/estudiantes {1000011}            => 201 + id
PATCH /api/estudiantes/{id}                => 200
DELETE /api/estudiantes/{id} (sin insc.)   => 200
POST /api/estudiantes {cedula duplicada}   => 409 cedula_duplicada
POST /api/estudiantes {email inválido}     => 422

POST /api/cursos {Curso CRUD Temporal}     => 201 + id
PATCH /api/cursos/{id}                     => 200
DELETE /api/cursos/{id} (sin insc.)        => 200
POST /api/inscripciones {curso, 1000011}   => 201
GET  /api/inscripciones?cedula=1000011     => 200, 1 registro
POST baja desde el gestor                  => 204
POST baja repetida                         => 409 baja_duplicada
GET  /api/bajas                            => 200 con el motivo
DELETE curso con inscripciones             => 409 curso_con_inscripciones
DELETE estudiante con inscripciones        => 409 estudiante_con_inscripciones
```

Ambas vistas web devolvieron `200` y contienen los controles del CRUD.

## 4. Estado final

Tras las pruebas se restauró el dataset dorado:

```json
{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}
```
