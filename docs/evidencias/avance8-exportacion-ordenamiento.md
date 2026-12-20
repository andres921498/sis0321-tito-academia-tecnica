# Evidencia Sprint 8 — Exportar CSV y ordenamiento de tablas

**Fecha:** 20/12/2026  
**Entorno:** Docker Compose (Laravel 13 / PHP 8.4 + PostgreSQL 18.7)

## 1. Exportar CSV de cada tabla

Cada tabla del gestor tiene un botón **"Exportar CSV"** que descarga un archivo con los datos **filtrados y ordenados que se ven en pantalla**:

- Cursos → `cursos_YYYY-MM-DD.csv`
- Estudiantes → `estudiantes_YYYY-MM-DD.csv`
- Inscripciones → `inscripciones_YYYY-MM-DD.csv`
- Bajas → `bajas_YYYY-MM-DD.csv`

El archivo incluye BOM UTF-8 para abrir correctamente en Excel, y escapa comillas y comas automáticamente.

## 2. Ordenamiento por columnas

Los encabezados de las tablas del gestor son clickeables (`▲▼`). Al hacer clic se ordena asc/desc por esa columna y se vuelve a renderizar sin recargar la página. Se aplica sobre los datos ya filtrados.

## 3. Verificación

```text
Gestor: botones "Exportar CSV" = 4, encabezados data-sort = 14, selects nativos = 0
GET /gestor => 200 (~0.06 s)
```

Datos conservados tras rebuild: 11 estudiantes, 4 cursos, 27 inscripciones, 3 bajas.
