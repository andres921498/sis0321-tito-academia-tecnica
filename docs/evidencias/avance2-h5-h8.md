# Evidencia Avance 2 — H5 a H8

**Fecha:** 20/12/2026  
**Entorno:** Docker Compose (app Laravel 13 / PHP 8.4, db PostgreSQL 18.7)  
**Comando de arranque:** `docker compose up -d --build`

## 1. Servicios

```text
NAME           STATUS                    PORTS
academia_app   Up                        127.0.0.1:8080->8080/tcp
academia_db    Up (healthy)              5432/tcp
```

`GET /salud` responde `200` y `GET /api/resumen` responde:

```json
{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}
```

## 2. H1 — Registrar curso con nombre único

```text
POST /api/cursos  { "nombre": "Curso A - Excel Avanzado", "capacidad": 20, "minimo_apertura": 10 }
=> 409
{"type":".../nombre_duplicado","title":"nombre_duplicado","status":409,
 "detail":"Ya existe un curso con ese nombre."}
```

## 3. H2 — Inscripción rechazada con cupo lleno

```text
POST /api/inscripciones { "curso_id": "b2222222-...", "estudiante_id": "11111111-...0001" }
=> 409
{"title":"cupo_lleno","status":409,
 "detail":"El curso «Curso B - Power BI» tiene 10 de 10 plazas ocupadas."}
```

Estudiante inexistente:

```text
=> 404
{"title":"estudiante_inexistente","status":404,"detail":"Estudiante no encontrado."}
```

Inscripción válida (buscando por cédula de identidad `1000001`):

```text
POST /api/inscripciones
{ "curso_id": "...", "estudiante_cedula": "1000001" }
=> 201 {"message":"Inscripción registrada."}
```

## 4. H3 — Baja y baja duplicada

```text
POST /api/inscripciones/{id}/baja { "motivo": "Prueba temporal" } => 204
POST /api/inscripciones/{id}/baja { "motivo": "Duplicada" }      => 409
{"title":"baja_duplicada","status":409,
 "detail":"La inscripción ya fue dada de baja."}
```

## 5. H4 — Saldo derivado

```text
GET /api/cursos
[
 {"nombre":"Curso A - Excel Avanzado","capacidad":20,"minimo_apertura":10,
  "inscripciones":7,"bajas":0,"ocupadas":7,"cupos_disponibles":13},
 {"nombre":"Curso B - Power BI","capacidad":10,"minimo_apertura":10,
  "inscripciones":10,"bajas":0,"ocupadas":10,"cupos_disponibles":0},
 {"nombre":"Curso C - Python Básico","capacidad":15,"minimo_apertura":null,
  "inscripciones":4,"bajas":0,"ocupadas":4,"cupos_disponibles":11}
]
```

`ocupadas = inscripciones - bajas` se calcula en la vista `v_ocupacion`; nunca se almacena.

## 6. H5 — Umbral de apertura

```text
PATCH /api/cursos/{id}/minimo { "minimo_apertura": 99 } => 400
{"title":"minimo_invalido","status":400,
 "detail":"El mínimo debe estar entre 0 y la capacidad."}

PATCH /api/cursos/{id}/minimo { "minimo_apertura": null } => 200
GET /api/alertas => []   # NULL no genera alerta
```

## 7. H6 / H7 — Alertas ordenadas por brecha

```text
GET /api/alertas
[{"nombre":"Curso A - Excel Avanzado","ocupadas":7,
  "minimo_apertura":10,"brecha":3}]
```

Curso B (`10 = 10`) y Curso C (`minimo_apertura = NULL`) no aparecen: se cumple RN-04/RN-05.

## 8. H8 — Resumen que responde la pregunta base

**¿Qué cursos necesitan difusión HOY para asegurar su apertura?**  
Respuesta: **1 curso (Curso A), con brecha total de 3 plazas.**

```json
{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}
```

Tras las pruebas se restauró el dataset con `docker compose exec app php artisan db:seed --force`.
