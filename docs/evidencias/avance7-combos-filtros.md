# Evidencia Sprint 7 — Combos futuristas y filtros de búsqueda

**Fecha:** 20/12/2026  
**Entorno:** Docker Compose (Laravel 13 / PHP 8.4 + PostgreSQL 18.7)

## 1. Combos sin estilos nativos

Se eliminaron todos los `<select>` nativos del navegador. Ahora cada desplegable es un componente propio (`.combo`) con:

- Fondo oscuro y borde luminoso cyan al activarse
- Buscador interno para filtrar opciones sin recorrer listas
- Opción seleccionada resaltada
- Cierre al hacer clic fuera del panel

Afecta a: elección de curso/estudiante al inscribir, elección de curso para inscribirse como estudiante, y selector "Actuar como".

## 2. Filtros de búsqueda en tablas

Cada tabla del gestor y del estudiante tiene un campo "Buscar..." que filtra los datos **en pantalla sin recargar**, sobre los campos relevantes:

| Tabla | Busca por |
|---|---|
| Cursos | nombre |
| Estudiantes | cédula, nombre, correo |
| Inscripciones | cédula, estudiante, curso, estado, motivo |
| Bajas | cédula, curso, motivo |
| Mis inscripciones (estudiante) | curso, estado, fecha |

Junto al filtro hay un botón "Todos" para limpiarlo y listar todo de nuevo, y un contador que muestra cuántos registros coinciden sobre el total.

## 3. Verificación

```text
Gestor: selects nativos = 0, combos = 2, filtros = 4
Estudiante: selects nativos = 0, combos = 2, filtros = 1
GET /gestor => 200 (~0.05 s)
GET /estudiante?cedula=1000003 => 200 (~0.08 s)
```

Datos conservados tras rebuild: 11 estudiantes, 4 cursos, 27 inscripciones, 3 bajas.
