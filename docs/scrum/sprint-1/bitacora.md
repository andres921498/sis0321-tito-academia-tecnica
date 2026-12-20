# Bitácora — Sprint 1

**Proyecto:** P-01 Academia técnica  
**Estudiante:** Cristhian Miguel Andres Tito Coapo

| Fecha | Rol activo | Qué hice | Impedimento | Decisión / acción |
|---|---|---|---|---|
| 08/12/2026 | PO / SM | Priorización del backlog y definición del Sprint Goal (H1–H4). | Alcance amplio para el tiempo disponible. | Se recortó a corte vertical H1–H4. |
| 09/12/2026 | Developer | Modelado de tablas y vista `v_ocupacion`. | Duda sobre dónde validar cupo lleno. | Se definió validar en servicio con transacción + FOR UPDATE. |
| 10/12/2026 | Developer | Implementación de H1 y H2 (alta de curso e inscripción). | Manejo de error por nombre duplicado. | Se mapeó a respuesta 409 problem+json. |
| 11/12/2026 | Developer / Revisor | Implementación de H3 (baja) y pruebas de rechazo. | Riesgo de doble baja. | Se reforzó con `UNIQUE(inscripcion_id)` y control en servicio. |
| 12/12/2026 | Developer | Integración de UI con API y mensajes de error. | Mensajes poco claros en pantalla. | Se mostró `detail` de problem+json en la interfaz. |
| 13/12/2026 | Developer / SM | Ejecución de pruebas y actualización de documentación. | Falta de evidencia ordenada. | Se creó carpeta `docs/evidencias/` y checklist de verificación. |
| 14/12/2026 | PO / Developer | Revisión final de entrega y ensayo de defensa. | Tiempo limitado para demo. | Se preparó guion de 6 minutos enfocado en H1–H4. |