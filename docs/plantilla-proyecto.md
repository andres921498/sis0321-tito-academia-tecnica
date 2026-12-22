# Plantilla de proyecto para estudiantes (SIS-0321 - Academia Técnica)

Esta plantilla sirve como punto de partida para organizar el trabajo del proyecto de aula. No es una entrega obligatoria: es una guía para que sepas **qué hacer, en qué orden y cómo demostrar que está terminado**.

## 1. Tablero plantilla

- **Trello:** <https://trello.com/b/4dHdW9v0/plantilla-proyecto-mipyme-sis-0321>
- Está en el workspace **SIS-0321**, es público y está marcado como plantilla.

### Cómo usarla

1. Abre el enlace del tablero plantilla.
2. Pulsa **Crear tablero a partir de la plantilla** (o **Menú → Más → Copiar tablero**).
3. Renómbralo con el nombre del proyecto y tu nombre: por ejemplo **"P-01 Academia Técnica - Cristhian Tito"**.
4. Elimina las tarjetas que no apliquen y agrega las que falten.
5. Comparte el tablero contigo mismo (y con el docente si lo pide).

> No trabajes directamente sobre la plantilla: cópiala primero.

## 2. Estructura del tablero

| Lista | Uso |
| --- | --- |
| **Por Hacer** | Todo lo que falta, priorizado |
| **En Curso** | Lo que estás trabajando ahora |
| **En Revisión** | Listo, pendiente de revisión del docente |
| **Hecho** | Cumple todos los criterios de aceptación |

Regla práctica: máximo **2 tarjetas en En Curso** a la vez.

## 3. Etiquetas y colores

| Etiqueta | Color | Se usa para |
| --- | --- | --- |
| **H1** | Verde | Historia H1 - Registrar maestro de cursos |
| **H2** | Azul | Historia H2 - Inscribir + cupo lleno |
| **H3** | Naranja | Historia H3 - Baja + rechazo duplicado |
| **H4** | Rojo | Historia H4 - Saldo derivado |
| **H5-H8** | Gris | Historias del Sprint 2 (H5 a H8) |
| **Alta prioridad** | Amarillo | Prioridad Alta |
| **Media prioridad** | Morado | Prioridad Media |
| **BD / SQL** | Azul claro | Esquema, consultas, migraciones y vistas SQL |
| **Backend / API** | Verde claro | Laravel, controladores, AcademiaService |
| **Frontend / UI** | Naranja claro | Blade, HTML, JS, dropdowns, CSS oscuro |
| **Pruebas** | Rojo claro | Pruebas manuales, dataset dorado, casos borde |
| **Docs** | Verde | README, UML, informe, plantilla Trello |
| **DevOps** | Lima | Docker, Compose, despliegue, DBeaver |

Toda tarjeta debe tener **al menos una etiqueta**.

## 4. Cómo escribir una tarjeta

Usa siempre esta estructura en la descripción:

```markdown
## Objetivo
¿Qué se quiere lograr y para qué?

## Criterios de aceptación
- Condición verificable 1
- Condición verificable 2
- Condición verificable 3

## Entregable
- Archivo, endpoint, documento o demo que lo evidencia.
```

Una tarjeta debe ser una **tarea verificable**, no un tema general. Si una tarjeta tiene más de 3 o 4 días de trabajo, divídela.

## 5. Flujo de trabajo

1. La tarjeta está en **Por Hacer** con objetivo y criterios claros.
2. Al empezar, se mueve a **En Curso** y se asigna a una persona.
3. Al terminar, se mueve a **En Revisión** con un comentario que indique qué se hizo y dónde verlo (commit, archivo, endpoint).
4. Revisa los criterios de aceptación contra la base de datos real.
5. Si cumple, se mueve a **Hecho**. Si no, vuelve a **En Curso** con un comentario.

## 6. Definición de terminado (Definition of Done)

Una tarjeta se considera terminada cuando:

- Cumple todos los criterios de aceptación.
- El código compila y el proyecto arranca desde cero con `docker compose up -d --build`.
- No rompe otras funcionalidades.
- Está documentada o tiene un ejemplo de uso.
- Tiene pruebas cuando corresponde (dataset dorado, casos borde).
- El cambio está subido al repositorio (`git push`).

## 7. Backlog de ejemplo adaptado a Academia Técnica

| # | Tarjeta | Etiqueta |
|---|---|---|
| 1 | Cómo usar esta plantilla | Setup |
| 2 | Definir el caso de negocio y el alcance (SUA) | Docs |
| 3 | Configurar el repositorio y la rama de trabajo | Setup |
| 4 | Modelar el dominio y las reglas de negocio RN-01 a RN-05 | Domain |
| 5 | Diseñar el esquema de base de datos (curso, estudiante, inscripcion, baja) | BD / SQL |
| 6 | Implementar las migraciones y vistas SQL (v_ocupacion, v_alertas, v_resumen) | BD / SQL |
| 7 | Cargar el dataset dorado (seed solo si vacío) | BD / SQL |
| 8 | Implementar registro de curso + validación duplicado (H1) | Backend / API |
| 9 | Implementar inscripción con transacción + rechazo cupo lleno (H2) | Backend / API |
| 10 | Implementar baja con transacción + rechazo baja duplicada (H3) | Backend / API |
| 11 | Implementar ocupación derivada = inscripciones - bajas (H4) | Backend / API |
| 12 | Implementar configuración de mínimo de apertura (H5) | Backend / API |
| 13 | Implementar consultar alertas con brecha (H6) | Backend / API |
| 14 | Implementar panel ordenado por brecha (H7) | Backend / API |
| 15 | Implementar resumen que responde la pregunta base (H8) | Backend / API |
| 16 | Construir vista gestor con tarjetas de sección, filtros, ordenamiento, CSV | Frontend / UI |
| 17 | Construir vista estudiante con dropdowns custom y "Actuar como" | Frontend / UI |
| 18 | Ejecutar pruebas manuales dataset dorado y casos borde | Pruebas |
| 19 | Crear los 9 diagramas UML | Docs |
| 20 | Escribir el README y el informe completo | Docs |
| 21 | Configurar el MCP de Trello (opcional) | Docs |
| 22 | Preparar la demo final y el video de sustentación | DevOps |
| 23 | Desplegar la aplicación (opcional) | DevOps |

Cada tarjeta puede adaptarse, quitarse o agregarse según tu caso de negocio.

## 8. Rúbrica sugerida (100 puntos)

| Criterio | Puntos |
| --- | --- |
| Caso de negocio y alcance (SUA, pregunta base) | 10 |
| Modelo de dominio y base de datos (reglas RN-01 a RN-05) | 15 |
| Funcionalidad principal completa (H1 a H8) | 25 |
| Validaciones y manejo de errores (problem+json) | 15 |
| Pruebas unitarias y de integración (dataset dorado, casos borde) | 15 |
| Documentación, README y UML | 10 |
| Demo y presentación | 10 |

## 9. Evidencias que deben quedar en Trello

- Tarjetas con descripción y criterios de aceptación.
- Comentarios con el avance y los enlaces a commits o archivos.
- Tarjetas en **Hecho** que realmente cumplan los criterios.
- Uso coherente de etiquetas.
- Checkboxes marcados en las tarjetas que los tengan.

## 10. Errores comunes que la plantilla ayuda a evitar

- Tener una sola tarjeta gigante llamada "Hacer el proyecto".
- Mover tarjetas a **Hecho** sin verificar criterios contra la BD real.
- No documentar cómo arrancar el sistema.
- Olvidar las pruebas o la demo.
- Subir credenciales o archivos de entorno (`.env`) al repositorio.

---

## Referencia adicional

Para conectar OpenCode con Trello mediante MCP, consulta:

- `sis0321-tito-academia-tecnica/docs/guia-mcp-trello.md`
