# Product Backlog — Academia técnica: cupos y apertura de cursos

**Proyecto:** P-01 — Academia técnica (cupos y apertura de cursos)  
**Estudiante:** Cristhian Miguel Andres Tito Coapo  
**Pregunta base:** ¿Qué cursos necesitan difusión HOY para asegurar su apertura?

## Criterios de priorización
1. H1–H4 forman el corte vertical mínimo (Avance 1).
2. H5–H8 agregan el valor de decisión (Avance 2).
3. La capacidad se estima con horas reales × 0.65.

## Historias de usuario

| ID | Historia | Criterio de aceptación (Dado/Cuando/Entonces) | Prioridad | Estimación (h) |
|---|---|---|---:|---:|
| H1 | Como coordinador, quiero registrar un curso con nombre, capacidad y mínimo opcional para tener el maestro de cursos. | **Dado** que ingreso un nombre único y capacidad > 0, **cuando** guardo el curso, **entonces** el curso se crea. **Dado** que el nombre ya existe, **cuando** intento crear otro igual, **entonces** el sistema rechaza con mensaje claro y no crea duplicado. | Alta | 3 |
| H2 | Como coordinador, quiero inscribir un estudiante en un curso para aumentar la ocupación. | **Dado** un curso con cupo disponible, **cuando** registro una inscripción, **entonces** las plazas ocupadas aumentan en 1. **Dado** que el curso está lleno (`ocupadas = capacidad`), **cuando** intento inscribir, **entonces** el sistema rechaza (409) y el saldo no cambia. | Alta | 4 |
| H3 | Como coordinador, quiero dar de baja una inscripción para corregir la ocupación. | **Dado** una inscripción activa, **cuando** registro la baja, **entonces** las plazas ocupadas disminuyen en 1. **Dado** una inscripción que ya tiene baja, **cuando** intento dar de baja otra vez, **entonces** el sistema rechaza (409) y el saldo no cambia. | Alta | 4 |
| H4 | Como coordinador, quiero consultar la ocupación derivada de un curso para saber el saldo real. | **Dado** inscripciones y bajas registradas, **cuando** consulto la ocupación, **entonces** el sistema muestra `ocupadas = inscripciones - bajas` (derivado, nunca almacenado). **Dado** un curso sin inscripciones, **cuando** consulto, **entonces** la ocupación es 0 (no error). | Alta | 3 |
| H5 | Como coordinador, quiero configurar el mínimo de apertura por curso para definir el umbral. | **Dado** un curso existente, **cuando** ingreso un mínimo válido (>=0 y <= capacidad) o NULL, **entonces** el sistema lo guarda. **Dado** un mínimo inválido, **cuando** intento guardar, **entonces** el sistema rechaza. | Media | 3 |
| H6 | Como coordinador, quiero consultar alertas con brecha para saber qué cursos están bajo mínimo. | **Dado** cursos con saldo y mínimo, **cuando** consulto alertas, **entonces** solo aparecen cursos con `ocupadas < minimo_apertura` y su brecha. La igualdad y NULL no generan alerta (RN-04/RN-05). | Media | 4 |
| H7 | Como coordinador, quiero ver un panel ordenado por brecha descendente para priorizar la difusión. | **Dado** varias alertas, **cuando** abro el panel, **entonces** los cursos se ordenan por brecha DESC y luego por nombre. | Media | 3 |
| H8 | Como coordinador, quiero un resumen que responda la pregunta base para decidir hoy. | **Dado** el estado actual de cursos, **cuando** veo el resumen, **entonces** se muestra el número de cursos en alerta y la brecha total, respondiendo: “¿Qué cursos necesitan difusión HOY para asegurar su apertura?”. | Media | 2 |

## Definition of Ready (DoR)
- Historia con criterio Dado/Cuando/Entonces.
- Dependencias identificadas.
- Estimación en horas (<= 4h por tarea).

## Definition of Done (DoD)
- Criterios de aceptación ejecutados y registrados.
- Integrado y funcionando contra la BD real.
- Sin credenciales ni secretos en el repositorio.
- Documentación y modelos UML actualizados.
- Revisión cruzada o revisión docente registrada.