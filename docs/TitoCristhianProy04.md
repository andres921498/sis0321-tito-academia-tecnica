# Informe de Modelado UML - Academia Técnica: cupos y apertura de cursos

**Proyecto individual:** Academia Técnica - cupos y apertura de cursos  
**Código de proyecto asignado:** P-01  
**Asignatura:** SIS-0321 Sistemas de Información II  
**Docente:** Msc. Lic. Andrés Grover Albino Chambi  
**Estudiante:** Cristhian Miguel Andres Tito Coapo  
**Patrón:** Saldo-Umbral-Alerta (SUA)  
**Metodología:** ABP + Scrum personal (9 sprints)  
**Stack:** Laravel 13 sobre PHP 8.4, PostgreSQL 18.7, Docker Compose  
**Arquitectura:** MVC (Modelo-Vista-Controlador), NO Clean Architecture  
**Fecha:** 22 de diciembre de 2026  
**Estado:** Completado (H1 a H8, sprints 1 a 9)

---

## Índice

1. [Introducción](#1-introducción)  
2. [Marco Teórico](#2-marco-teórico)  
3. [Objetivos](#3-objetivos)  
4. [Metodología](#4-metodología)  
5. [Análisis y Diseño](#5-análisis-y-diseño)  
6. [Implementación](#6-implementación)  
7. [Pruebas y Resultados](#7-pruebas-y-resultados)  
8. [Conclusiones](#8-conclusiones)  
9. [Recomendaciones](#9-recomendaciones)  
10. [Referencias](#10-referencias)  
Anexos  

---

## 1. Introducción

### 1.1. Contexto y problemática

En las instituciones técnicas de educación superior, la apertura de un curso depende de alcanzar un número mínimo de estudiantes inscritos. Cuando un curso no alcanza ese mínimo, no puede abrirse y los estudiantes quedan sin la oportunidad de cursarlo. El coordinador académico necesita saber, en tiempo real, qué cursos están por debajo del mínimo de inscritos para poder difundirlos y asegurar su apertura.

El problema central es: **¿qué cursos necesitan difusión hoy para asegurar su apertura?** Responder esta pregunta requiere calcular el saldo real de cada curso (inscripciones menos bajas), compararlo con el umbral de apertura configurado y generar alertas solo cuando el saldo sea estrictamente menor al umbral.

### 1.2. Objetivo del sistema

Desarrollar un sistema de información de apoyo a la decisión (DSS) basado en el patrón Saldo-Umbral-Alerta (SUA) que permita a un coordinador académico registrar cursos, inscribir estudiantes, dar de bajas inscripciones y consultar en todo momento qué cursos necesitan difusión para alcanzar su cupo mínimo de apertura.

### 1.3. Alcance

El sistema incluye:
- Registro, edición y eliminación de cursos (maestro de cursos).
- Registro de estudiantes con cédula pública memorable.
- Inscripción de estudiantes en cursos con validación de cupo lleno.
- Dar de baja inscripciones con rechazo de bajas duplicadas.
- Consulta de ocupación derivada (`ocupadas = inscripciones - bajas`).
- Configuración del mínimo de apertura por curso.
- Consultar alertas con brecha (cursos bajo mínimo).
- Panel ordenado por brecha descendente.
- Resumen que responde la pregunta base del negocio.
- Dos vistas simuladas sin login completo: Coordinador Académico (gestor) y Estudiante.

No incluye: autenticación completa con roles, pagos, generación de certificados, o matrícula académica formal.

---

## 2. Marco Teórico

### 2.1. Patrón Saldo-Umbral-Alerta (SUA)

El patrón SUA es un enfoque de diseño de sistemas de información donde el saldo de una entidad se deriva de eventos (transacciones) y no se almacena como atributo estático. Se compone de tres elementos:

- **Saldo derivado:** el valor actual se calcula sumando eventos positivos y restando eventos negativos. Nunca se almacena ni se edita directamente.
- **Umbral:** un valor de referencia configurable por entidad que define el mínimo aceptable.
- **Alerta:** se dispara solo cuando el saldo es estrictamente menor al umbral. La igualdad no genera alerta.

En este sistema:
- Saldo: `ocupadas = inscripciones - bajas`
- Umbral: `minimo_apertura` por curso
- Alerta: `ocupadas < minimo_apertura` (estricto, sin incluir igualdad)

### 2.2. Arquitectura MVC

El proyecto sigue el patrón Modelo-Vista-Controlador (MVC) impuesto por Laravel 13:

- **Modelo:** representa los datos y las reglas de negocio (`Curso`, `Estudiante`, `Inscripcion`, `Baja`, `AcademiaService`).
- **Vista:** las plantillas Blade que renderizan la interfaz de usuario (`gestor/index.blade.php`, `estudiante/index.blade.php`, `layouts/app.blade.php`).
- **Controlador:** traduce las peticiones HTTP en llamadas al servicio de dominio y prepara los datos para la vista (`CursoController`, `EstudianteController`).

MVC separa las responsabilidades, facilita el mantenimiento y permite cambiar la vista sin afectar la lógica de negocio.

### 2.3. Reglas de negocio (RN-01 a RN-05)

| Regla | Enunciado |
|-------|-----------|
| **RN-01** | Saldo derivado. El saldo se calcula desde los eventos; no se almacena ni se edita. |
| **RN-02** | Rechazo. La operación inválida se rechaza con mensaje claro y no altera el saldo. |
| **RN-03** | Cantidad válida. Cantidades mayores a cero; sin fechas imposibles. |
| **RN-04** | Alerta estricta. Comparación estricta: igual al umbral = sin alerta. |
| **RN-05** | Sin umbral, sin alerta. Registro con umbral NULL no genera alerta hasta configurarlo. |

### 2.4. Vistas SQL derivadas

- `v_ocupacion`: calcula `ocupadas = inscripciones - bajas` por curso.
- `v_alertas`: cursos con `ocupadas < minimo_apertura` y su brecha.
- `v_resumen`: `cursos_en_alerta`, `brecha_total_plazas`, `total_cursos`, `total_ocupadas`.

---

## 3. Objetivos

### 3.1. Objetivo general

Implementar un sistema de información de apoyo a la decisión basado en el patrón Saldo-Umbral-Alerta (SUA) que permita a un coordinador académico gestionar cursos, inscripciones y bajas, y determinar en tiempo real qué cursos necesitan difusión para asegurar su apertura, utilizando Laravel 13, PostgreSQL 18.7 y Docker Compose bajo arquitectura MVC.

### 3.2. Objetivos específicos

1. Modelar el dominio académico (cursos, estudiantes, inscripciones, bajas) con las reglas de negocio RN-01 a RN-05.
2. Definir los casos de uso y el contrato de persistencia mediante un servicio de dominio (`AcademiaService`) que desacople la lógica de PostgreSQL.
3. Implementar la persistencia en PostgreSQL con transacciones y bloqueo de fila (`FOR UPDATE`) para evitar condiciones de carrera.
4. Exponer una API HTTP y vistas web con validación de entrada y respuestas de error estandarizadas (`application/problem+json`).
5. Crear las tablas, restricciones y vistas SQL (`v_ocupacion`, `v_alertas`, `v_resumen`) y cargar un dataset dorado reproducible.
6. Contenerizar la aplicación y la base de datos con Docker Compose y documentar el diseño en el README y en diagramas UML.

---

## 4. Metodología

Se aplicó una metodología de **Aprendizaje Basado en Proyectos (ABP)** combinada con **Scrum personal**, estructurada en 9 sprints:

| Sprint | Enfoque | Historias / Tareas |
|--------|---------|-------------------|
| Sprint 1 | Corte vertical SUA (H1-H4) | Registro de curso, inscripción, baja, ocupación derivada |
| Sprint 2 | Reglas de decisión (H5-H8) | Mínimo de apertura, alertas, panel ordenado, resumen |
| Sprint 3 | Vistas CRUD | CRUD de cursos y estudiantes |
| Sprint 4 | Ajustes front-end | Mejoras de UI/UX |
| Sprint 5 | Dashboard | KPIs y anillo de ocupación |
| Sprint 6 | Ancho y seed | Seed guard contra sobrescribir datos |
| Sprint 7 | Combos y filtros | Búsqueda y filtrado de tablas |
| Sprint 8 | Exportación CSV y ordenamiento | Exportar CSV por tabla, ordenar columnas |
| Sprint 9 | Tarjetas de sección | Navegación directa por secciones en el gestor |

Cada sprint aplicó su propia planificación, bitácora y definición de terminado (DoD).

---

## 5. Análisis y Diseño

### 5.1. Historias de usuario H1 a H8

| ID | Historia | Prioridad |
|----|----------|-----------|
| H1 | Como coordinador, quiero registrar un curso con nombre, capacidad y mínimo opcional para tener el maestro de cursos. | Alta |
| H2 | Como coordinador, quiero inscribir un estudiante en un curso para aumentar la ocupación. | Alta |
| H3 | Como coordinador, quiero dar de baja una inscripción para corregir la ocupación. | Alta |
| H4 | Como coordinador, quiero consultar la ocupación derivada de un curso para saber el saldo real. | Alta |
| H5 | Como coordinador, quiero configurar el mínimo de apertura por curso para definir el umbral. | Media |
| H6 | Como coordinador, quiero consultar alertas con brecha para saber qué cursos están bajo mínimo. | Media |
| H7 | Como coordinador, quiero ver un panel ordenado por brecha descendente para priorizar la difusión. | Media |
| H8 | Como coordinador, quiero un resumen que responda la pregunta base para decidir hoy. | Media |

### 5.2. Casos de uso (CU1 a CU9)

- **CU1:** Registrar curso (maestro) - Coordinador
- **CU2:** Inscribirse en un curso (evento que suma) - Estudiante (y CA en nombre del estudiante)
- **CU3:** Dar de baja inscripción (evento que resta) - Coordinador
- **CU4:** Validar cupo disponible (incluido obligatoriamente en CU2)
- **CU5:** Consultar ocupación de un curso (saldo derivado) - Coordinador
- **CU6:** Configurar mínimo de apertura (umbral) - Coordinador
- **CU7:** Consultar alertas con brecha - Coordinador
- **CU8:** Ver panel y resumen - Coordinador
- **CU9:** Consultar mis inscripciones - Estudiante

Relaciones: CU2 ..> CU4 «include»; CU3 ..> CU4 «include».

### 5.3. Diagrama 5.1 - Casos de Uso

**Propósito:** ¿Qué hace el sistema y para quién?

**Actores:** Coordinador Académico (CA), Estudiante (E).

**Relaciones:** CA → CU1, CU3, CU5, CU6, CU7, CU8, CU2; E → CU2, CU9; CU2 ..> CU4 «include»; CU3 ..> CU4 «include».

```plantuml
@startuml
left to right direction
actor "Coordinador Academico" as CA
actor "Estudiante" as E
rectangle "AcademiaTecnica" {
  usecase "Registrar curso" as CU1
  usecase "Inscribirse en curso" as CU2
  usecase "Dar de baja" as CU3
  usecase "Validar cupo" as CU4
  usecase "Consultar ocupaci��n" as CU5
  usecase "Configurar m��nimo" as CU6
  usecase "Consultar alertas" as CU7
  usecase "Ver panel y resumen" as CU8
  usecase "Consultar mis inscripciones" as CU9
}
CA --> CU1
CA --> CU2
CA --> CU3
CA --> CU5
CA --> CU6
CA --> CU7
CA --> CU8
E --> CU2
E --> CU9
CU2 ..> CU4 : >>
CU3 ..> CU4 : >>
@enduml
```

### 5.4. Modelo de dominio

```
Curso: id (UUID), nombre (único), capacidad, minimo_apertura (opcional/NULL)
Estudiante: id (UUID interno), cedula (VARCHAR(20) UNIQUE, clave pública), nombre, email
Inscripcion: id, curso_id, estudiante_id, fecha_inscripcion  (evento que suma)
Baja: id, inscripcion_id, fecha_baja, motivo                (evento que resta)
```

**Nota (RN-01):** La existencia (plazas ocupadas) NO es un atributo. Se deriva de los eventos.

### 5.5. Diagrama 5.2 - Clases

**Propósito:** ¿Cuál es la estructura estática del dominio?

**Nota (RN-01):** La existencia (plazas ocupadas) NO es un atributo; se deriva de los eventos.

```plantuml
@startuml
skinparam classAttributeIconSize 0
hide empty members

class Curso {
  id : UUID
  nombre : String
  capacidad : Integer
  minimo_apertura : Integer [0..1]
}
class Estudiante {
  id : UUID
  nombre : String
  email : String
}
class Inscripcion {
  id : UUID
  curso_id : UUID
  estudiante_id : UUID
  fecha : DateTime
}
class Baja {
  id : UUID
  inscripcion_id : UUID
  fecha : DateTime
  motivo : String
}

Curso "1" *-- "1..*" Inscripcion : registra >
Estudiante "1" -- "0..*" Inscripcion : realiza >
Inscripcion "1" -- "0..1" Baja : tiene >

note bottom of Curso
  La existencia (plazas ocupadas) NO es un atributo:
  se deriva de los eventos (inscripciones - bajas).
  Esto es RN-01 modelado.
end note
@enduml
```

### 5.6. Diagrama 5.3 - Objetos (Dataset dorado)

**Propósito:** ¿El modelo soporta el escenario real? Valida los tres casos borde.

**Objetos:** 10 estudiantes + 3 cursos:
- Curso A - Excel Avanzado: capacidad 20, mínimo 10, 7 inscripciones → **ALERTA**, brecha 3
- Curso B - Power BI: capacidad 10, mínimo 10, 10 inscripciones → SIN ALERTA (igualdad, RN-04)
- Curso C - Python Básico: capacidad 15, mínimo NULL, 4 inscripciones → SIN ALERTA (sin umbral, RN-05)

**Resumen esperado:** 1 curso en alerta, brecha total 3 plazas.

```plantuml
@startuml
object "estudiante_1 : Estudiante" as e1 {
  nombre = "Estudiante 1"
  email = "e1@academia.edu"
}
object "estudiante_2 : Estudiante" as e2 {
  nombre = "Estudiante 2"
  email = "e2@academia.edu"
}
object "estudiante_3 : Estudiante" as e3 {
  nombre = "Estudiante 3"
  email = "e3@academia.edu"
}

object "curso_A : Curso" as cA {
  nombre = "Curso A - Excel Avanzado"
  capacidad = 20
  minimo_apertura = 10
}
object "inscripcion_A1 : Inscripcion" as iA1
object "inscripcion_A2 : Inscripcion" as iA2
object "inscripcion_A3 : Inscripcion" as iA3
object "inscripcion_A4 : Inscripcion" as iA4
object "inscripcion_A5 : Inscripcion" as iA5
object "inscripcion_A6 : Inscripcion" as iA6
object "inscripcion_A7 : Inscripcion" as iA7

object "curso_B : Curso" as cB {
  nombre = "Curso B - Power BI"
  capacidad = 10
  minimo_apertura = 10
}
object "inscripcion_B1 : Inscripcion" as iB1
object "inscripcion_B2 : Inscripcion" as iB2
object "inscripcion_B3 : Inscripcion" as iB3
object "inscripcion_B4 : Inscripcion" as iB4
object "inscripcion_B5 : Inscripcion" as iB5
object "inscripcion_B6 : Inscripcion" as iB6
object "inscripcion_B7 : Inscripcion" as iB7
object "inscripcion_B8 : Inscripcion" as iB8
object "inscripcion_B9 : Inscripcion" as iB9
object "inscripcion_B10 : Inscripcion" as iB10

object "curso_C : Curso" as cC {
  nombre = "Curso C - Python Básico"
  capacidad = 15
  minimo_apertura = null
}
object "inscripcion_C1 : Inscripcion" as iC1
object "inscripcion_C2 : Inscripcion" as iC2
object "inscripcion_C3 : Inscripcion" as iC3
object "inscripcion_C4 : Inscripcion" as iC4

cA -- iA1
cA -- iA2
cA -- iA3
cA -- iA4
cA -- iA5
cA -- iA6
cA -- iA7

cB -- iB1
cB -- iB2
cB -- iB3
cB -- iB4
cB -- iB5
cB -- iB6
cB -- iB7
cB -- iB8
cB -- iB9
cB -- iB10

cC -- iC1
cC -- iC2
cC -- iC3
cC -- iC4

e1 -- iA1
e2 -- iA2
e3 -- iA3

note bottom of cA : 7 ocupadas, min 10 -> ALERTA, brecha 3
note bottom of cB : 10 ocupadas, min 10 -> sin alerta (igualdad)
note bottom of cC : 4 ocupadas, min NULL -> sin alerta (sin umbral)
@enduml
```

### 5.7. Diagrama 5.4 - Secuencia

**Escenario A - Estudiante se inscribe (evento que suma con validación de cupo):**

```plantuml
@startuml
actor "Estudiante" as E
participant "Vista (Blade)" as V
participant "Api\InscripcionController" as IC
participant "AcademiaService" as S
database "PostgreSQL" as DB

E -> V : seleccionar curso y enviar inscripci��n
V -> IC : POST /api/inscripciones (curso_id, estudiante_id)
IC -> S : inscribir(estudiante_id, curso_id)
S -> DB : BEGIN TRANSACTION
S -> DB : SELECT * FROM curso WHERE id = ? FOR UPDATE
S -> DB : SELECT COUNT(*) FROM inscripcion WHERE curso_id = ?
alt cupo lleno (ocupadas >= capacidad)
  S --> IC : error cupo_lleno
  IC --> V : 409 problem+json
  V --> E : mensaje "Cupo lleno"
else valida
  S -> DB : INSERT INTO inscripcion (curso_id, estudiante_id, fecha)
  S -> DB : COMMIT
  S --> IC : inscripcion registrada
  IC --> V : 201 Created
  V --> E : inscripcion confirmada, saldo actualizado
end
@enduml
```

**Escenario B - Coordinador da de baja (evento que resta con rechazo):**

```plantuml
@startuml
actor "Coordinador" as C
participant "Vista (Blade)" as V
participant "CursoController" as CC
participant "AcademiaService" as S
database "PostgreSQL" as DB

C -> V : solicitar baja (inscripcion_id, motivo)
V -> CC : DELETE /api/inscripciones/{id}
CC -> S : darBaja(inscripcion_id, motivo)
S -> DB : BEGIN TRANSACTION
S -> DB : SELECT * FROM inscripcion WHERE id = ? FOR UPDATE
alt inscripcion no existe
  S --> CC : error inscripcion_inexistente
  CC --> V : 404 problem+json
  V --> C : mensaje "Inscripcion no encontrada"
else inscripcion ya tiene baja
  S --> CC : error baja_duplicada
  CC --> V : 409 problem+json
  V --> C : mensaje "La inscripcion ya fue dada de baja"
else valida
  S -> DB : INSERT INTO baja (inscripcion_id, motivo, fecha)
  S -> DB : COMMIT
  S --> CC : baja registrada
  CC --> V : 204 No Content
  V --> C : baja confirmada, saldo recalculado
end
@enduml
```

**Punto clave:** RN-02 no es un CHECK: depende de varias filas (inscripción + baja existente), se resuelve en la capa de negocio dentro de una transacción con bloqueo.

### 5.8. Diagrama 5.5 - Actividades

**Propósito:** ¿Cómo fluye el proceso de negocio completo?

**Swimlanes:** Coordinador Académico | Sistema | Estudiante

```plantuml
@startuml
|Coordinador| start
:Abre el panel de ocupaci��n;
|Sistema|
:Calcula ocupadas = inscripciones - bajas (v_ocupacion);
:Genera alertas y brechas (v_alertas);
|Coordinador|
if (��Hay cursos en alerta?) then (s��)
  :Decide quǸ curso difundir segǧn brecha;
  :Registra curso / da de baja;
  else (no)
  :Continǧa la operaci�n;
endif
|Estudiante|
:Selecciona curso y se inscribe;
|Sistema|
:Valida cupo disponible (v_ocupacion);
if (��Cupo disponible?) then (s��)
  :Registra inscripci��n;
  else (no)
  :Rechaza inscripci��n (cupo lleno);
endif
|Sistema|
:Recalcula saldos y actualiza el panel;
stop
@enduml
```

**Punto clave:** La decisión de difundir es humana; el cálculo es del sistema. Eso es un DSS (Sistema de Apoyo a Decisiones), no un autómata.

### 5.9. Diagrama 5.6 - Estados

**Propósito:** ¿Cómo evoluciona la entidad clave (Curso)?

**Estados:** SinUmbral (mínimo = NULL), EnNivel (ocupadas >= mínimo), BajoMinimo (ocupadas < mínimo, alerta).

**Guardas estrictas:** La igualdad (ocupadas == mínimo) nunca activa la alerta.

```plantuml
@startuml
[*] --> SinUmbral : crear curso (mínimo = null)
state SinUmbral : mínimo = null (RN-05)
state EnNivel : ocupadas >= mínimo
state BajoMinimo : ocupadas < mínimo (alerta)

SinUmbral --> EnNivel : configurar_Minimo [ocupadas >= mínimo]
SinUmbral --> BajoMinimo : configurar_Minimo [ocupadas < mínimo]
EnNivel --> EnNivel : inscripción registrada [ocupadas >= mínimo]
EnNivel --> BajoMinimo : inscripción registrada [ocupadas < mínimo]
BajoMinimo --> EnNivel : inscripción registrada [ocupadas >= mínimo]
BajoMinimo --> BajoMinimo : inscripción registrada [ocupadas < mínimo]
BajoMinimo --> BajoMinimo : baja registrada [ocupadas < mínimo]
BajoMinimo --> EnNivel : baja registrada [ocupadas >= mínimo]
@enduml
```

### 5.10. Diagrama 5.7 - Componentes

**Propósito:** ¿Qué módulos de software existen?

**Componentes:** Vista Blade (frontend), API Laravel (backend), Controladores, AcademiaService, Modelos Eloquent, Vistas SQL (v_ocupacion, v_alertas, v_resumen), PostgreSQL 18.7.

```plantuml
@startuml
component "Vista Blade" as UI
component "API Laravel" as API {
  component "Controladores" as Ctrl
  component "AcademiaService" as Svc
  component "Modelos Eloquent" as Models
}
database "PostgreSQL 18.7" as DB

UI ..> API : fetch /api (JSON)
API --> UI : problem+json / HTML
Ctrl ..> Svc : llama casos de uso
Svc ..> Models : consulta/escribe
Svc --> DB : SQL (Query Builder, vistas)
Models ..> DB : Eloquent / Query Builder
@enduml
```

**Punto clave:** El módulo de alertas consume existencias desde las vistas; no las recalcula por su cuenta. Una sola fuente de verdad.

### 5.11. Diagrama 5.8 - Paquetes (Arquitectura MVC)

**Propósito:** ¿Cómo se organizan las capas del software?

**Paquetes:** Presentation, Application, Domain, Infrastructure. Regla de dependencia: cada capa solo conoce a la capa inmediatamente inferior.

```plantuml
@startuml
allowmixing
skinparam monochrome false
skinparam shadowing false
skinparam handwritten false
skinparam defaultTextAlignment center
skinparam packageStyle rectangle
skinparam roundCorner 10

title Arquitectura MVC - Academia Técnica: Cupos y Apertura de Cursos

top to bottom direction

package "Presentation\nCapa de presentación\n(Rutas, Controladores, Vistas Blade)" as Presentation #E8F5E9 {
  class "web.php\nRutas web" as Web
  class "api.php\nRutas API" as Api
  class "CursoController\nSaludController\nApi/*" as Controladores
  class "resources/views/\nVistas Blade" as Vistas
}

package "Application\nCapa de aplicación\n(Servicio de dominio)" as Application #FFF9C4 {
  class "AcademiaService\nCasos de uso SUA" as Svc
}

package "Domain\nCapa de dominio\n(Modelos y reglas de negocio)" as Domain #E3F2FD {
  class "Curso\nEntidad" as Curso
  class "Inscripcion\nEntidad" as Inscripcion
  class "Baja\nEntidad" as Baja
}

package "Infrastructure\nCapa de infraestructura\n(BD, migraciones, vistas SQL)" as Infrastructure #FCE4EC {
  class "database/migrations/\nMigraciones" as Mig
  class "database/seeders/\nSeeders" as Seed
  class "v_ocupacion\nv_alertas\nv_resumen" as VistasSQL
  database "PostgreSQL 18.7\nBD �academia�" as DB
}

Web ..> Svc : usa
Api ..> Svc : usa
Controladores ..> Svc : prepara datos
Vistas ..> Svc : muestra datos

Svc ..> Curso : consulta
Svc ..> Inscripcion : consulta
Svc ..> Baja : consulta

Svc --> Mig : ejecuta
Svc --> Seed : ejecuta
Svc --> VistasSQL : consulta

Mig --> DB : crea esquema
Seed --> DB : carga datos
VistasSQL --> DB : lee tablas

note bottom of Domain
  Flujo: HTTP -> Controlador -> Servicio -> Modelo -> BD
  El Domain no depende de Presentation ni Infrastructure.
end note

@enduml
```

### 5.12. Diagrama 5.9 - Despliegue

**Propósito:** ¿Cómo se despliega el sistema?

**Nodos:** PC del coordinador (navegador) → Host con Docker Engine → Contenedor `app` (Laravel + PHP 8.4, :8080) y Contenedor `db` (PostgreSQL 18.7, :5432 red interna) → Volumen `pgdata` para persistencia.

```plantuml
@startuml
skinparam shadowing false
skinparam defaultTextAlignment center

node "PC del coordinador\n(navegador)" as PC {
  artifact "Navegador web\nhttp://127.0.0.1:8080" as Browser
}

node "Host\nDocker Engine + compose" as HOST {
  node "Contenedor �app�\nLaravel 13 + PHP 8.4\n:8080" as APP {
    artifact "artisan serve\npublic/index.php" as Laravel
    artifact "app/ (MVC)" as AppCode
  }
  node "Contenedor �db�\nPostgreSQL 18.7-trixie\n:5432 (red interna)" as DB {
    artifact "PostgreSQL 18.7\nBD �academia�" as PG
    database "pgdata (volumen)" as VOL
    artifact "01_schema � 02_seed\n03_vistas (init)" as INIT
  }
}

Browser --> Laravel : HTTP\n127.0.0.1:8080
Laravel --> PG : Query Builder\ndb:5432 (red interna)
PG --> VOL : persistencia
INIT --> PG : solo 1.er arranque\n(volumen vacio)

note right of APP
  El puerto 5432 no se publica al host:
  solo la API lo alcanza por la red interna.
  Reinicio al dataset dorado:
  docker compose down -v && docker compose up -d
end note

note bottom of HOST
  Publicación solo en loopback (127.0.0.1).
  Arranque: docker compose up -d --build
end note
@enduml
```

---

## 6. Implementación

### 6.1. Stack tecnológico

| Componente | Tecnología |
|------------|------------|
| Backend | Laravel 13 sobre PHP 8.4 |
| Base de datos | PostgreSQL 18.7-trixie |
| Contenedores | Docker y Docker Compose |
| Arquitectura | MVC (no Clean Architecture) |
| Frontend | Blade + HTML + CSS oscuro + JS vanilla |
| API | RESTful con `application/problem+json` para errores |

### 6.2. Endpoints API

| Método | Ruta | Propósito |
|--------|------|-----------|
| GET | `/` y `/gestor` | Panel del gestor (resumen H8) |
| GET | `/estudiante?cedula=...` | Vista simulada del estudiante |
| GET | `/salud` | Health check (app + versión PostgreSQL) |
| GET | `/api/cursos` | Ocupación derivada por curso (H4) |
| POST | `/api/cursos` | Registrar curso (H1) |
| PATCH | `/api/cursos/{id}` | Editar curso |
| DELETE | `/api/cursos/{id}` | Eliminar curso sin inscripciones |
| PATCH | `/api/cursos/{id}/minimo` | Configurar umbral de apertura (H5) |
| GET | `/api/alertas` | Alertas con brecha (H6) |
| GET | `/api/resumen` | Panel y resumen ordenados por brecha (H7-H8) |
| POST | `/api/inscripciones` | Registrar inscripción (H2) |
| POST | `/api/inscripciones/{id}/baja` | Registrar baja (H3, solo gestor) |
| GET | `/api/inscripciones?cedula=...` | Listar inscripciones |
| GET | `/api/bajas` | Historial de bajas |
| GET | `/api/estudiantes` | Listar estudiantes |
| POST | `/api/estudiantes` | Crear estudiante |
| PATCH | `/api/estudiantes/{id}` | Editar estudiante |
| DELETE | `/api/estudiantes/{id}` | Eliminar estudiante sin inscripciones |

### 6.3. Base de datos

**Tablas:** `curso`, `estudiante`, `inscripcion`, `baja` con claves foráneas y restricciones.  
**Vistas SQL:** `v_ocupacion`, `v_alertas`, `v_resumen`.  
**Seeder:** carga el dataset dorado solo cuando la tabla `estudiante` tiene 0 filas, preservando datos de usuario.

---

## 7. Pruebas y Resultados

### 7.1. Dataset dorado (tres casos borde)

| Curso | Capacidad | Mínimo | Inscripciones | Bajas | Ocupadas | Alerta | Brecha |
|-------|-----------|--------|---------------|-------|----------|--------|--------|
| Curso A - Excel Avanzado | 20 | 10 | 7 | 0 | 7 | **SÍ** | 3 |
| Curso B - Power BI | 10 | 10 | 10 | 0 | 10 | NO (igualdad) | 0 |
| Curso C - Python Básico | 15 | NULL | 4 | 0 | 4 | NO (sin umbral) | 0 |

**Resumen esperado:** `{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}`

Esto valida:
- **H6:** Solo Curso A aparece en alerta (7 < 10).
- **RN-04:** Curso B (10 = 10) no alerta por igualdad.
- **RN-05:** Curso C (mínimo NULL) no alerta por falta de umbral.

### 7.2. Evidencias por sprint

| Sprint | Enfoque | Estado |
|--------|---------|--------|
| Sprint 1 | H1-H4 (corte vertical SUA) | Completo |
| Sprint 2 | H5-H8 (reglas de decisión) | Completo |
| Sprint 3 | Vistas CRUD | Completo |
| Sprint 4 | Ajustes front-end | Completo |
| Sprint 5 | Dashboard | Completo |
| Sprint 6 | Ancho y seed | Completo |
| Sprint 7 | Combos y filtros | Completo |
| Sprint 8 | Exportación CSV y ordenamiento | Completo |
| Sprint 9 | Tarjetas de sección | Completo |

---

## 8. Conclusiones

1. El patrón **Saldo-Umbral-Alerta (SUA)** resultó efectivo para modelar el problema de apertura de cursos, permitiendo calcular el saldo real desde eventos sin almacenarlo directamente.
2. La arquitectura **MVC de Laravel 13** proporcionó una separación clara de responsabilidades entre el dominio, la presentación y la infraestructura.
3. El uso de **vistas SQL derivadas** (`v_ocupacion`, `v_alertas`, `v_resumen`) centralizó el cálculo del saldo y evitó duplicar lógica en múltiples lugares.
4. Las **transacciones con bloqueo `FOR UPDATE`** garantizaron consistencia ante operaciones concurrentes de inscripción y baja.
5. La interfaz de usuario con **dropdowns custom y tarjetas de sección** mejoró la experiencia del coordinador al permitir navegación directa y selección visual de actores.
6. El sistema responde correctamente la pregunta base del negocio: ¿qué cursos necesitan difusión hoy para asegurar su apertura?

---

## 9. Recomendaciones

1. **Implementar autenticación y autorización completa** con roles de usuario (coordinador, estudiante) en lugar de vistas simuladas.
2. **Agregar notificaciones automáticas** (email o push) cuando un curso entre en estado de alerta.
3. **Implementar historial de cambios** de umbrales y ocupaciones para auditoría.
4. **Agregar reportes exportables en PDF** además de CSV para documentos oficiales.
5. **Considerar despliegue en un entorno de nube** (AWS, Azure, DigitalOcean) con HTTPS y dominio propio.
6. **Agregar pruebas automatizadas** (PHPUnit y pruebas de integración) para asegurar la calidad del código.
7. **Implementar paginación** en las tablas del gestor para manejar grandes volúmenes de datos.

---

## 10. Referencias

1. Laravel 13 Documentation. <https://laravel.com/docs>
2. PostgreSQL 18 Documentation. <https://www.postgresql.org/docs/>
3. Docker Compose Documentation. <https://docs.docker.com/compose/>
4. Gamma, E., et al. (1994). *Design Patterns: Elements of Reusable Object-Oriented Software*. Addison-Wesley.
5. Fowler, M. (2002). *Patterns of Enterprise Application Architecture*. Addison-Wesley.
6. Pressman, R. S. (2010). *Ingeniería del Software: Una aproximación profesional*. McGraw-Hill.
7. Object Management Group (OMG). *UML 2.5.1 Specification*. <https://www.omg.org/spec/UML/>

---

## Anexos

### A. Estructura del repositorio

```
sis0321-tito-academia-tecnica/
├── README.md
├── compose.yaml
├── Dockerfile
├── database/
│   ├── migrations/
│   ├── seeders/
│   └── sql/
├── docs/
│   ├── Informe-Modelado-UML-Academia-Tecnica.md
│   ├── plantilla-proyecto.md
│   ├── guia-mcp-trello.md
│   ├── models-uml/
│   ├── scrum/
│   ├── evidencias/
│   └── instrucciones/
├── app/
│   ├── Http/Controllers/
│   ├── Models/
│   ├── Services/AcademiaService.php
│   └── Exceptions/BusinessException.php
├── resources/views/
│   ├── gestor/index.blade.php
│   ├── estudiante/index.blade.php
│   └── layouts/app.blade.php
├── public/js/academia.js
├── routes/
│   ├── web.php
│   └── api.php
└── docker/
    └── entrypoint.sh
```

### B. Declaración de uso de IA

| Herramienta | Propósito | Alcance |
|-------------|-----------|---------|
| Asistente de IA (OpenCode) | Apoyo en redacción, revisión de código y generación de documentación | Borradores de README, artefactos Scrum y diagramas PlantUML; el estudiante revisó, ejecutó y validó cada resultado |
| Laravel Artisan | Migraciones, semilla y pruebas | Ejecución del esquema, del dataset dorado y de PHPUnit dentro de Docker |
| PlantUML | Renderizado de diagramas | Exportación de `.puml` a PNG/SVG |
| PostgreSQL 18.7 en Docker | Verificación de la base real | Consultas a las vistas y comprobación del saldo posterior a cada rechazo |

Todo el código y las pruebas fueron ejecutados contra la pila real. Las decisiones de negocio, la verificación de los resultados y la sustentación son responsabilidad del estudiante.

---

**Fin del informe.**
