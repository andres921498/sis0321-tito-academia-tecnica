# Evidencias Avance 1 (H1–H4) — P-01 Academia técnica

**Fecha de verificación:** 14/12/2026  
**Estudiante:** Cristhian Miguel Andres Tito Coapo

## 1. Precondición
- Base de datos reiniciada desde cero (volumen nuevo).
- Aplicación levantada con Docker Compose.
- Dataset dorado cargado (Cursos A, B, C).

## 2. Dataset dorado esperado

| Curso | Capacidad | Mínimo | Inscripciones | Bajas | Ocupadas | Alerta | Brecha |
|---|---:|---:|---:|---:|---:|:---:|---:|
| Curso A - Excel Avanzado | 20 | 10 | 7 | 0 | 7 | Sí | 3 |
| Curso B - Power BI | 10 | 10 | 10 | 0 | 10 | No (igualdad) | 0 |
| Curso C - Python Básico | 15 | NULL | 4 | 0 | 4 | No (NULL) | 0 |

**Resumen esperado:** 1 curso en alerta · brecha total 3 plazas.

## 3. Prueba de humo PDC-A1 (adaptada)

| Paso | Acción | Resultado esperado | Resultado observado | Estado |
|---|---|---|---|---|
| 1 | Ejecutar arranque/migración/seed desde cero | Sin error |  | ☐ |
| 2 | Consultar ocupaciones | 7 / 10 / 4 |  | ☐ |
| 3 | Consultar curso sin inscripciones (nuevo) | Ocupadas = 0, no error |  | ☐ |
| 4 | Registrar inscripción en curso lleno (Curso B, cap 10) | Rechazo 409; saldo sigue en 10 |  | ☐ |
| 5 | Registrar baja válida en Curso A | Acepta; ocupadas baja de 7 a 6 |  | ☐ |
| 6 | Registrar baja duplicada sobre misma inscripción | Rechazo 409; saldo no cambia |  | ☐ |
| 7 | Reiniciar BD y repetir paso 2 | Mismos valores 7/10/4 |  | ☐ |

## 4. Evidencia por historia

### H1 · Registrar maestro y duplicado
- **Dado** nombre único y capacidad válida, **cuando** creo curso, **entonces** se guarda.
- **Dado** nombre duplicado, **cuando** intento crear, **entonces** rechazo 409/validación y no se crea duplicado.
- **Evidencia:** captura de alta exitosa + captura de rechazo por duplicado.
- **Commit:** `__________`

### H2 · Evento que suma y cupo lleno
- **Dado** curso con cupo disponible, **cuando** inscribo, **entonces** ocupadas +1.
- **Dado** curso lleno, **cuando** inscribo, **entonces** rechazo 409 y saldo no cambia.
- **Evidencia:** captura/transcripción de inscripción aceptada y rechazo cupo lleno.
- **Commit:** `__________`

### H3 · Evento que resta y rechazo
- **Dado** inscripción activa, **cuando** doy de baja, **entonces** ocupadas -1.
- **Dado** inscripción ya dada de baja, **cuando** repito baja, **entonces** rechazo 409 y saldo no cambia.
- **Evidencia:** captura/transcripción de baja válida y baja duplicada rechazada.
- **Commit:** `__________`

### H4 · Saldo derivado y registro vacío
- **Dado** inscripciones y bajas, **cuando** consulto ocupación, **entonces** `ocupadas = inscripciones - bajas`.
- **Dado** curso sin inscripciones, **cuando** consulto, **entonces** ocupadas = 0 (no error).
- **Evidencia:** captura de vista/consulta de `v_ocupacion`.
- **Commit:** `__________`

## 5. Notas
- El rechazo por cupo lleno ocurre al **inscribir** (H2).
- La baja conserva su propia validación de consistencia (H3): la inscripción debe existir y no puede tener baja previa.
- No existe columna de saldo editable; el saldo se deriva siempre de eventos.