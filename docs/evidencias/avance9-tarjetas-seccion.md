# Evidencia Sprint 9 — Tarjetas de sección en el gestor

**Fecha:** 20/12/2026  
**Entorno:** Docker Compose (Laravel 13 / PHP 8.4 + PostgreSQL 18.7)

## 1. Problema

El gestor mostraba todas las tablas en una sola página larga. Para llegar a "Historial de bajas" había que hacer scroll por cursos, estudiantes e inscripciones.

## 2. Solución

Se agregaron **4 tarjetas de sección** debajo de los KPIs:

| Tarjeta | Ícono | Sección que abre |
|---|---|---|
| Cursos | 📚 | Ocupación por curso + formulario de curso |
| Estudiantes | 👨‍🎓 | Lista de estudiantes + formulario de estudiante |
| Inscripciones | 📝 | Inscribir + tabla de inscripciones |
| Bajas | 📉 | Historial de bajas |

Al hacer clic en una tarjeta, se muestra **solo esa sección** y se ocultan las demás. La sección activa se mantiene destacada con borde cyan. Al entrar al gestor, la sección predeterminada es "Cursos".

Cada tarjeta muestra un contador con la cantidad de registros de esa sección (se actualiza al filtrar).

## 3. Verificación

```text
Gestor: 4 tarjetas de sección
Sección activa al entrar: Cursos
GET /gestor => 200 (~0.06 s)
```

Datos conservados tras rebuild: 11 estudiantes, 4 cursos, 27 inscripciones, 3 bajas.
