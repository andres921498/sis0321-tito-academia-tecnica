# Evidencia Sprint 6 — Ancho completo y conservación de datos

**Fecha:** 20/12/2026

## 1. Problema

Un rebuild reconstruía el contenedor `app` y `docker/entrypoint.sh` ejecutaba `php artisan db:seed --force` sin condición, sobreescribiendo datos creados desde la interfaz. El usuario pidió mejoras visuales, no pérdida de datos.

## 2. Corrección

`docker/entrypoint.sh` cuenta los estudiantes con PDO antes de sembrar:

```sh
if [ "$ESTUDIANTES" = "0" ]; then
  php artisan db:seed --force
else
  echo "Datos existentes conservados: $ESTUDIANTES estudiantes."
fi
```

Verificación con `docker compose restart app`:

```text
Aplicando migraciones... Nothing to migrate.
Datos existentes conservados: 11 estudiantes.
estudiantes | cursos | inscripciones | bajas
11          | 4      | 26            | 3
```

Los datos del usuario (Curso D, 5 inscripciones, 3 bajas) siguen intactos tras el reinicio.

## 3. Uso del ancho completo

`main` pasó de `max-width: 1280px` a `width: 100%; max-width: none`, con `padding: 1.6rem 2rem`. La rejilla del dashboard pasó a `minmax(0, 2.2fr) minmax(320px, 1fr)` y los KPIs a `minmax(210px, 1fr)`, de modo que en pantallas anchas se distribuyen por todo el viewport sin dejar márgenes laterales grandes.

`GET /gestor` => 200 en 0.056 s, con anillo y 8 KPIs presentes.
