# Sprint 1 — Planificación

**Proyecto:** P-01 Academia técnica — cupos y apertura de cursos  
**Sprint:** 1 (corte vertical H1–H4)  
**Periodo:** 08/12/2026 – 14/12/2026  
**Sprint Goal:** Entregar un corte vertical funcional (H1–H4) que permita registrar cursos, inscribir, dar de baja y consultar ocupación derivada, con rechazo correcto y saldo no almacenado.

## Capacidad
- Horas disponibles (estimadas): 16 h
- Factor de enfoque (ABP individual): 0.65
- Capacidad comprometida: ~10 h

## Historias comprometidas
- H1 Registrar maestro (3 h)
- H2 Evento que suma + rechazo por cupo lleno (4 h)
- H3 Evento que resta + rechazo por baja duplicada (4 h)
- H4 Saldo derivado (3 h)

**Total estimado:** 14 h (ajustado a capacidad con foco en corte vertical mínimo)

## Tareas (Sprint Backlog)

| Tarea | Historia | Est. (h) | Estado |
|---|---|---:|---|
| Diseñar esquema `curso`, `inscripcion`, `baja` y restricciones | H1-H4 | 2 | Hecho |
| Crear vista `v_ocupacion` (saldo derivado) | H4 | 1 | Hecho |
| Implementar registro de curso + validación de duplicado | H1 | 2 | Hecho |
| Implementar inscripción con transacción + FOR UPDATE + rechazo cupo lleno | H2 | 3 | Hecho |
| Implementar baja con transacción + rechazo baja duplicada | H3 | 3 | Hecho |
| Construir pantalla de panel/detalle y mensajes de error | H1-H4 | 2 | Hecho |
| Ejecutar pruebas manuales del dataset dorado y casos borde | H1-H4 | 1 | Hecho |

## Riesgos y mitigaciones
- **Riesgo:** inconsistencia de saldo por concurrencia.  
  **Mitigación:** transacciones + `SELECT ... FOR UPDATE`.
- **Riesgo:** falta de tiempo.  
  **Mitigación:** recortar alcance a H1–H4 (sin H5–H8).
- **Riesgo:** errores de entorno.  
  **Mitigación:** usar Docker Compose y script de arranque reproducible.