# Informe de Modelado UML — Academia técnica: cupos y apertura de cursos

**Proyecto individual:** Academia técnica — cupos y apertura de cursos  
**Código de proyecto asignado:** P-01  
**Asignatura:** SIS-0321 Sistemas de Información II  
**Docente:** Msc. Lic. Andrés Grover Albino Chambi  
**Estudiante:** Cristhian Miguel Andres Tito Coapo  
**Patrón:** Saldo–Umbral–Alerta (SUA)  
**Metodología:** ABP · Scrum personal  
**Stack:** Laravel 13 sobre PHP 8.4, PostgreSQL 18.7, Docker Compose  
**Arquitectura:** MVC (Modelo–Vista–Controlador)  
**Fecha:** 14/12/2026  
**Avance:** 1 (corte vertical H1–H4)

---

## 1. Introducción

El sistema permite a un coordinador académico registrar cursos con su capacidad y su mínimo de apertura, inscribir estudiantes, dar de bajas inscripciones, y saber en todo momento qué cursos están por debajo del mínimo de inscritos (necesitan difusión para poder abrirse).

La pregunta base del producto es: **¿Qué cursos necesitan difusión HOY para asegurar su apertura?**

El sistema aplica el patrón **Saldo–Umbral–Alerta (SUA)**:
- **Saldo derivado:** `plazas ocupadas = inscripciones − bajas` (nunca se almacena ni se edita a mano)
- **Umbral configurable:** `minimo_apertura` por curso
- **Alerta estricta:** se alerta solo si `ocupadas < minimo_apertura`. La igualdad **no** alerta.
- **Brecha:** `minimo_apertura − ocupadas`

---

## 2. Las cinco reglas de negocio (RN-01 a RN-05)

| Regla | Enunciado |
|-------|-----------|
| **RN-01** | Saldo derivado. El saldo se calcula desde los eventos; no se almacena ni se edita. |
| **RN-02** | Rechazo. La operación inválida se rechaza con mensaje claro y no altera el saldo. |
| **RN-03** | Cantidad válida. Cantidades mayores a cero; sin fechas imposibles. |
| **RN-04** | Alerta estricta. Comparación estricta: igual al umbral → sin alerta. |
| **RN-05** | Sin umbral, sin alerta. Registro con umbral NULL no genera alerta hasta configurarlo. |

---

## 3. Los 9 diagramas UML

El orden interno de la estación 1 es: estructura (Casos de uso, Clases, Objetos) → dinámica (Secuencia, Actividades, Estados) → implementación (Componentes, Paquetes, Despliegue).

---

### 3.1. Diagrama 1 — Casos de Uso

**Propósito:** ¿Qué hace el sistema y para quién?

**Actores:**
- Coordinador Académico (CA): registra cursos, da de bajas inscripciones, configura mínimos, consulta panel, resumen y alertas.
- Estudiante (E): se inscribe en cursos y consulta sus propias inscripciones.

**Casos de uso (CU1–CU9):**
- CU1: Registrar curso (maestro) — CA
- CU2: Inscribirse en un curso (evento que suma) — E (y CA puede hacerlo en nombre del estudiante)
- CU3: Dar de baja inscripción (evento que resta) — CA
- CU4: Validar cupo disponible (incluido obligatoriamente en CU2)
- CU5: Consultar ocupación de un curso (saldo derivado) — CA
- CU6: Configurar mínimo de apertura (umbral) — CA
- CU7: Consultar alertas con brecha — CA
- CU8: Ver panel y resumen — CA
- CU9: Consultar mis inscripciones — E

**Relaciones:**
- CA → CU1, CU3, CU5, CU6, CU7, CU8
- E → CU2, CU9
- CA → CU2 (inscribe en nombre del estudiante)
- CU2 ..> CU4 : «include» (validación de cupo lleno es obligatoria y reutilizada)
- CU3 ..> CU4 : «include» (validación de baja inválida)

```plantuml
@startuml
left to right direction
actor "Coordinador Académico" as CA
actor "Estudiante" as E
rectangle "AcademiaTecnica" {
  usecase "Registrar curso" as CU1
  usecase "Inscribirse en curso" as CU2
  usecase "Dar de baja" as CU3
  usecase "Validar cupo" as CU4
  usecase "Consultar ocupación" as CU5
  usecase "Configurar mínimo" as CU6
  usecase "Consultar alertas" as CU7
  usecase "Ver panel y resumen" as CU8
  usecase "Consultar mis inscripciones" as CU9
}
CA --> CU1
CA --> CU3
CA --> CU5
CA --> CU6
CA --> CU7
CA --> CU8
CA --> CU2
E --> CU2
E --> CU9
CU2 ..> CU4 : >>
CU3 ..> CU4 : >>
@enduml
```

**Punto clave:** «Validar cupo» es «include» porque es obligatorio y reutilizado, no opcional. Cada CU se corresponde con una historia H1–H8.

---

### 3.2. Diagrama 2 — Clases

**Propósito:** ¿Cuál es la estructura estática del dominio?

**Clases:**
- `Curso`: id (UUID), nombre (único), capacidad, minimo_apertura (opcional/NULL)
- `Estudiante`: id (UUID), nombre, email (único)
- `Inscripcion`: id, curso_id, estudiante_id, fecha_inscripcion (evento que suma)
- `Baja`: id, inscripcion_id, fecha_baja, motivo (evento que resta)

**Relaciones:**
- Curso "1" *-- "1..*" Inscripcion : registra
- Estudiante "1" -- "0..*" Inscripcion : realiza
- Inscripcion "1" -- "0..1" Baja : tiene

**Nota importante (RN-01):** La existencia (plazas ocupadas) NO es un atributo. Se deriva de los eventos.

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

**Punto clave:** La ausencia deliberada del atributo `existencia` es RN-01 modelada en el diagrama de clases.

---

### 3.3. Diagrama 3 — Objetos (Dataset dorado)

**Propósito:** ¿El modelo soporta el escenario real? Valida las tres situaciones borde.

**Objetos:**
- `estudiante_1..10 : Estudiante` — 10 estudiantes ficticios
- `curso_A : Curso` — nombre = "Curso A - Excel Avanzado", capacidad = 20, minimo_apertura = 10
- `inscripcion_A1..A7 : Inscripcion` — 7 inscripciones para Curso A (estudiantes 1 a 7)
- `curso_B : Curso` — nombre = "Curso B - Power BI", capacidad = 10, minimo_apertura = 10
- `inscripcion_B1..B10 : Inscripcion` — 10 inscripciones para Curso B (estudiantes 1 a 10)
- `curso_C : Curso` — nombre = "Curso C - Python Básico", capacidad = 15, minimo_apertura = NULL
- `inscripcion_C1..C4 : Inscripcion` — 4 inscripciones para Curso C (estudiantes 1 a 4)

**Resultados derivados:**
- Curso A: 7 ocupadas, mín 10 → ALERTA, brecha 3
- Curso B: 10 ocupadas, mín 10 → SIN ALERTA (igualdad, RN-04)
- Curso C: 4 ocupadas, mín NULL → SIN ALERTA (sin umbral, RN-05)

**Resumen esperado:** 1 curso en alerta · brecha total 3 plazas.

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

e1 -- iA1
e2 -- iA2
e3 -- iA3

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

note bottom of cA : 7 ocupadas, mín 10 → ALERTA, brecha 3
note bottom of cB : 10 ocupadas, mín 10 → sin alerta (igualdad)
note bottom of cC : 4 ocupadas, mín NULL → sin alerta (sin umbral)
@enduml
```

**Punto clave:** Este diagrama es el dataset dorado dibujado. Valida el modelo contra los tres casos borde antes de programar.

---

### 3.4. Diagrama 4 — Secuencia

**Propósito:** ¿Cómo interactúan los objetos en los dos casos críticos (inscripción del estudiante y baja del coordinador)?

**Escenario A — Estudiante se inscribe (evento que suma con validación de cupo):**

```plantuml
@startuml
actor "Estudiante" as E
participant "Vista (Blade)" as V
participant "Api\InscripcionController" as IC
participant "AcademiaService" as S
database "PostgreSQL" as DB

E -> V : seleccionar curso y enviar inscripción
V -> IC : POST /api/inscripciones (curso_id, estudiante_id)
IC -> S : inscribir(estudiante_id, curso_id)
S -> DB : BEGIN TRANSACTION
S -> DB : SELECT * FROM curso WHERE id = ? FOR UPDATE
S -> DB : SELECT COUNT(*) FROM inscripcion WHERE curso_id = ?
alt cupo lleno (ocupadas >= capacidad)
  S --> IC : error cupo_lleno
  IC --> V : 409 problem+json
  V --> E : mensaje "Cupo lleno, no se puede inscribir"
else cupo disponible
  S -> DB : INSERT INTO inscripcion (curso_id, estudiante_id, fecha)
  S -> DB : COMMIT
  S --> IC : inscripción registrada
  IC --> V : 201 Created
  V --> E : inscripción confirmada
end
@enduml
```

**Escenario B — Coordinador da de baja (evento que resta con rechazo):**

```plantuml
@startuml
actor "Coordinador" as C
participant "Vista (Blade)" as V
participant "Api\BajaController" as BC
participant "AcademiaService" as S
database "PostgreSQL" as DB

C -> V : solicitar baja (inscripcion_id, motivo)
V -> BC : DELETE /api/inscripciones/{id}
BC -> S : darBaja(inscripcion_id, motivo)
S -> DB : BEGIN TRANSACTION
S -> DB : SELECT * FROM inscripcion WHERE id = ? FOR UPDATE
alt inscripción no existe
  S --> BC : error inscripcion_inexistente
  BC --> V : 404 problem+json
  V --> C : mensaje "Inscripción no encontrada"
else inscripción ya tiene baja
  S --> BC : error baja_duplicada
  BC --> V : 409 problem+json
  V --> C : mensaje "La inscripción ya fue dada de baja"
else válida
  S -> DB : INSERT INTO baja (inscripcion_id, motivo, fecha)
  S -> DB : COMMIT
  S --> BC : baja registrada
  BC --> V : 204 No Content
  V --> C : baja confirmada, saldo recalculado
end
@enduml
```

**Punto clave:** RN-02 no es un CHECK: depende de varias filas (inscripción + baja existente), se resuelve en la capa de negocio dentro de una transacción con bloqueo.

---

### 3.5. Diagrama 5 — Actividades

**Propósito:** ¿Cómo fluye el proceso de negocio completo?

**Swimlanes:** Coordinador Académico | Estudiante | Sistema

```plantuml
@startuml
|Coordinador| start
:Abre el panel de ocupación;
|Sistema|
:Calcula ocupadas = inscripciones - bajas (v_ocupacion);
:Genera alertas y brechas (v_alertas);
|Coordinador|
if (¿Hay cursos en alerta?) then (sí)
  :Decide qué curso difundir según brecha;
  :Registra curso / da de baja;
  else (no)
  :Continúa la operación;
endif
|Estudiante|
:Selecciona curso y se inscribe;
|Sistema|
:Valida cupo disponible (v_ocupacion);
if (¿Cupo disponible?) then (sí)
  :Registra inscripción;
  else (no)
  :Rechaza inscripción (cupo lleno);
endif
|Sistema|
:Recalcula saldos y actualiza el panel;
stop
@enduml
```

**Punto clave:** La decisión de difundir es humana; el cálculo es del sistema. Eso es un DSS (Sistema de Apoyo a Decisiones), no un autómata.

---

### 3.6. Diagrama 6 — Estados

**Propósito:** ¿Cómo evoluciona la entidad clave (Curso)?

**Estados:**
- `SinUmbral`: mínimo = NULL (RN-05, sin alerta)
- `EnNivel`: ocupadas >= mínimo
- `BajoMinimo`: ocupadas < mínimo (alerta activa)

**Transiciones:**
- `crear curso` → SinUmbral (si mínimo es NULL)
- `configurarMinimo` [existencia >= mínimo] → EnNivel
- `configurarMinimo` [existencia < mínimo] → BajoMinimo
- `inscripcionRegistrada` [existencia >= mínimo] → EnNivel (desde BajoMinimo)
- `inscripcionRegistrada` [existencia < mínimo] → BajoMinimo (desde EnNivel)
- `bajaRegistrada` [existencia < mínimo] → BajoMinimo
- `bajaRegistrada` [existencia >= mínimo] → EnNivel

**Guardas estrictas:** La igualdad (`ocupadas == mínimo`) nunca activa la alerta.

```plantuml
@startuml
[*] --> SinUmbral : crear curso (mínimo = null)
state SinUmbral : mínimo = null (RN-05)
state EnNivel : ocupadas >= mínimo
state BajoMinimo : ocupadas < mínimo (alerta)

SinUmbral --> EnNivel : configurarMínimo [ocupadas >= mínimo]
SinUmbral --> BajoMinimo : configurarMínimo [ocupadas < mínimo]
EnNivel --> EnNivel : inscripción registrada [ocupadas >= mínimo]
EnNivel --> BajoMinimo : inscripción registrada [ocupadas < mínimo]
BajoMinimo --> EnNivel : inscripción registrada [ocupadas >= mínimo]
BajoMinimo --> BajoMinimo : inscripción registrada [ocupadas < mínimo]
BajoMinimo --> BajoMinimo : baja registrada [ocupadas < mínimo]
BajoMinimo --> EnNivel : baja registrada [ocupadas >= mínimo]
@enduml
```

---

### 3.7. Diagrama 7 — Componentes

**Propósito:** ¿Qué módulos de software existen?

**Componentes:**
- `Vista Blade (frontend)`: interfaz de usuario (panel, detalle, formularios)
- `API Laravel (backend)`: rutas web y API JSON bajo `/api`
- `Controladores`: CursoController, SaludController, Api\CursoController, Api\InscripcionController, Api\BajaController
- `Servicio de dominio`: AcademiaService (casos de uso SUA y transacciones)
- `Modelos Eloquent`: Curso, Inscripcion, Baja
- `Vistas SQL`: v_ocupacion, v_alertas, v_resumen
- `Base de datos`: PostgreSQL 18.7

**Relaciones:**
- Vista Blade consume API JSON vía fetch
- Controladores traducen HTTP a Servicio
- AcademiaService consulta vistas SQL y registra eventos
- Vistas SQL leen de tablas curso, inscripcion, baja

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

---

### 3.8. Diagrama 8 — Paquetes (Arquitectura MVC)

**Propósito:** ¿Cómo se organizan las capas del software?

Nota: Este proyecto usa **MVC (Laravel)**, no Clean Architecture. Las dependencias van desde la entrada HTTP hacia el servicio de dominio y la base de datos, en un solo sentido de arriba hacia abajo.

**Paquetes:**
- `Presentation`: rutas web.php y api.php, controladores, vistas Blade.
- `Application`: AcademiaService (casos de uso SUA).
- `Domain`: modelos Curso, Inscripcion, Baja con reglas de negocio RN-01 a RN-05.
- `Infrastructure`: migraciones, seeders, vistas SQL (v_ocupacion, v_alertas, v_resumen) y PostgreSQL 18.7.

**Regla de dependencia:** cada capa solo conoce a la capa inmediatamente inferior. El Domain no conoce Presentation ni Infrastructure.

```plantuml
@startuml
skinparam monochrome false
skinparam shadowing false
skinparam handwritten false
skinparam defaultTextAlignment center
skinparam packageStyle rectangle
skinparam roundCorner 10

title Arquitectura MVC — Academia Técnica: Cupos y Apertura de Cursos

top to bottom direction

package "Presentation\nCapa de presentación\n(Rutas, Controladores, Vistas Blade)" #E8F5E9 {
  class "web.php\nRutas web" as Web
  class "api.php\nRutas API" as Api
  class "CursoController\nSaludController\nApi\\*" as Controladores
  class "resources/views/\nVistas Blade" as Vistas
}

package "Application\nCapa de aplicación\n(Servicio de dominio)" #FFF9C4 {
  class "AcademiaService\nCasos de uso SUA" as Svc
}

package "Domain\nCapa de dominio\n(Modelos y reglas de negocio)" #E3F2FD {
  class "Curso\nEntidad" as Curso
  class "Inscripcion\nEntidad" as Inscripcion
  class "Baja\nEntidad" as Baja
}

package "Infrastructure\nCapa de infraestructura\n(BD, migraciones, vistas SQL)" #FCE4EC {
  class "database/migrations/\nMigraciones" as Mig
  class "database/seeders/\nSeeders" as Seed
  class "v_ocupacion\nv_alertas\nv_resumen" as VistasSQL
  database "PostgreSQL 18.7\nBD «academia»" as DB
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
  Flujo: HTTP → Controlador → Servicio → Modelo → BD
  El Domain no depende de Presentation ni Infrastructure.
end note
@enduml
```

**Punto clave:** El flujo es unidireccional: HTTP llega a Presentation, pasa por Application (servicio), consulta Domain (modelos) y llega a Infrastructure (base de datos). Cada capa tiene colores distintivos para diferenciarla visualmente.

---

### 3.9. Diagrama 9 — Despliegue

**Propósito:** ¿Cómo se despliega el sistema?

**Nodos:**
- PC del coordinador (navegador)
- Host con Docker Engine
  - Contenedor `app` (Laravel + PHP 8.4, puerto 8080)
  - Contenedor `db` (PostgreSQL 18.7, puerto 5432, red interna)
- Volumen `pgdata` para persistencia

```plantuml
@startuml
skinparam shadowing false
skinparam defaultTextAlignment center

node "PC del coordinador\n(navegador)" as PC {
  artifact "Navegador web\nhttp://127.0.0.1:8080" as Browser
}

node "Host\nDocker Engine + compose" as HOST {
  node "Contenedor «app»\nLaravel 13 + PHP 8.4\n:8080" as APP {
    artifact "artisan serve\npublic/index.php" as Laravel
    artifact "app/ (MVC)" as AppCode
  }
  node "Contenedor «db»\nPostgreSQL 18.7-trixie\n:5432 (red interna)" as DB {
    artifact "PostgreSQL 18.7\nBD «academia»" as PG
    database "pgdata (volumen)" as VOL
    artifact "01_schema · 02_seed\n03_vistas (init)" as INIT
  }
}

Browser --> Laravel : HTTP\n127.0.0.1:8080
Laravel --> PG : Npgsql/Query Builder\ndb:5432 (red interna)
PG --> VOL : persistencia
INIT --> PG : solo 1.er arranque\n(volumen vacío)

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

## 4. Dataset dorado (tres casos borde)

| Curso | Capacidad | Mínimo | Inscripciones | Bajas | Ocupadas | Alerta | Brecha |
|-------|-----------|--------|---------------|-------|----------|--------|--------|
| Curso A - Excel Avanzado | 20 | 10 | 7 | 0 | 7 | **SÍ** | 3 |
| Curso B - Power BI | 10 | 10 | 10 | 0 | 10 | NO (igualdad) | — |
| Curso C - Python Básico | 15 | NULL | 4 | 0 | 4 | NO (sin umbral) | — |

**Resumen esperado:** 1 curso en alerta · brecha total 3 plazas.

---

## 5. Trazabilidad H1–H4 (Avance 1) con los diagramas UML

| Historia | Caso de uso | Diagramas que la sustentan | Tablas / vistas | Evidencia |
|----------|-------------|----------------------------|-----------------|-----------|
| H1 · Alta de maestro y duplicado | CU1 | Casos de uso, Clases | `curso` | `ui-inicial.png`, `ui-error-duplicado.png` |
| H2 · Evento que suma y cupo lleno | CU2, CU4 | Casos de uso, Clases, Secuencia | `inscripcion`, `v_ocupacion` | `transcripcion-h1-h4.txt`, `ui-error-cupo.png` |
| H3 · Evento que resta y rechazo | CU3 | Casos de uso, Clases, Secuencia, Estados | `baja`, `v_ocupacion` | `transcripcion-h1-h4.txt`, `ui-detalle-curso.png` |
| H4 · Saldo derivado y registro vacío | CU4, CU5 | Clases (nota RN-01), Objetos | `v_ocupacion` | `transcripcion-h1-h4.txt`, `ui-inicial.png` |

---

## 6. Checklist del álbum UML (los 9 diagramas)

| # | Diagrama | Criterio de aceptación |
|---|----------|----------------------|
| 1 | Casos de Uso | Con «include» correcto en la validación (CU4) |
| 2 | Clases | Sin atributo de saldo/existencia (RN-01 visible en el modelo) |
| 3 | Objetos | Con los 3 registros dorados (alerta, igualdad, NULL) |
| 4 | Secuencia | Del evento de resta con alt de rechazo |
| 5 | Actividades | Del proceso con swimlanes (Coordinador / Sistema) |
| 6 | Estados | Con guardas estrictas (la igualdad no alerta) |
| 7 | Componentes | Con el módulo de alertas consumiendo existencias |
| 8 | Paquetes | Con dependencias en un solo sentido (MVC) |
| 9 | Despliegue | Con nodos, artefactos y rutas (Docker + Laravel + PostgreSQL) |
| — | Coherencia | CU → clases → esquema → vistas → historias H1–H4 |

---

## 7. Estructura del repositorio (adaptada a Laravel MVC)

```
sis0321-tito-academia-tecnica/
├── README.md
├── composer.json
├── composer.lock
├── artisan
├── phpunit.xml
├── vite.config.js
├── package.json
├── .dockerignore
├── .editorconfig
├── .env.example
├── .gitattributes
├── .gitignore
├── Dockerfile
├── compose.yaml
├── LICENSE
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── CursoController.php
│   │   │   ├── SaludController.php
│   │   │   └── Api/
│   │   │       ├── CursoController.php
│   │   │       ├── InscripcionController.php
│   │   │       └── BajaController.php
│   │   └── Requests/
│   ├── Models/
│   │   ├── Curso.php
│   │   ├── Inscripcion.php
│   │   └── Baja.php
│   ├── Services/
│   │   └── AcademiaService.php
│   └── Support/
│       └── ProblemDetails.php
├── bootstrap/
│   └── app.php
├── config/
├── database/
│   ├── migrations/
│   │   └── 2026_12_13_000001_create_academia_schema.php
│   └── seeders/
│       └── AcademiaSeeder.php
├── docker/
│   └── entrypoint.sh
├── docs/
│   ├── Informe-Modelado-UML-Academia-Tecnica.md
│   ├── plantilla-proyecto.md
│   ├── guia-mcp-trello.md
│   ├── uml/                    # diagramas exportados (PNG/SVG)
│   ├── models-uml/             # fuentes PlantUML (.puml)
│   ├── evidencias/
│   └── scrum/
│       ├── product-backlog.md
│       ├── sprint-1/
│       │   ├── planificacion.md
│       │   ├── burndown.md
│       │   └── bitacora.md
│       └── revisiones/
│           └── acta-11-12.md
├── public/
│   ├── css/academia.css
│   └── js/academia.js
├── resources/
│   └── views/
│       ├── layouts/app.blade.php
│       └── cursos/
│           ├── index.blade.php
│           └── show.blade.php
├── routes/
│   ├── web.php
│   └── api.php
├── storage/
└── tests/
    └── Feature/AcademiaApiTest.php
```

---

## 8. Declaración de uso de IA

| Herramienta | Propósito | Alcance |
|-------------|-----------|---------|
| Asistente de IA (OpenCode) | Apoyo en redacción, revisión de código y generación de documentación | Borradores de README, artefactos Scrum y diagramas PlantUML; el estudiante revisó, ejecutó y validó cada resultado |
| Laravel Artisan | Migraciones, semilla y pruebas | Ejecución del esquema, del dataset dorado y de PHPUnit dentro de Docker |
| PlantUML | Renderizado de los diagramas | Exportación de `.puml` a PNG/SVG |
| PostgreSQL 18.7 en Docker | Verificación de la base real | Consultas a las vistas y comprobación del saldo posterior a cada rechazo |

Todo el código y las pruebas fueron ejecutados contra la pila real. Las decisiones de negocio, la verificación de los resultados y la sustentación son responsabilidad del estudiante.

---

## Anexo A — Unificación de diagramas UML (fuentes → informe)

Los diagramas fuentes viven en `docs/models-uml/` (PlantUML `.puml`) y se exportan a `docs/uml/` (PNG/SVG) para insertarse en este informe. A continuación la correspondencia uno a uno:

| # | Diagrama | Fuente (`.puml`) | Exportar a `docs/uml/` | Inserta en informe |
|---|----------|------------------|------------------------|--------------------|
| 1 | Casos de Uso | `01-casos-de-uso.puml` | `uml/01-casos-de-uso.png` | §3.1 |
| 2 | Clases | `02-clases.puml` | `uml/02-clases.png` | §3.2 |
| 3 | Objetos | `03-objetos.puml` | `uml/03-objetos.png` | §3.3 |
| 4 | Secuencia — inscripción | `04-secuencia-inscripcion.puml` | `uml/04-secuencia-inscripcion.png` | §3.4 |
| 4b | Secuencia — baja | `04b-secuencia-baja.puml` | `uml/04b-secuencia-baja.png` | §3.4 |
| 5 | Actividades | `05-actividades.puml` | `uml/05-actividades.png` | §3.5 |
| 6 | Estados | `06-estados.puml` | `uml/06-estados.png` | §3.6 |
| 7 | Componentes | `07-componentes.puml` | `uml/07-componentes.png` | §3.7 |
| 8 | Paquetes (MVC) | `08-paquetes.puml` | `uml/08-paquetes.png` | §3.8 |
| 9 | Despliegue | `09-despliegue.puml` | `uml/09-despliegue.png` | §3.9 |

### Comandos para exportar (requiere PlantUML + Java)

Desde la carpeta `docs/models-uml/`:

```bash
# Exportar todos los diagramas a docs/uml/
for f in *.puml; do
  plantuml -tpng -o ../uml/ "$f"
done

# O exportar uno individual
plantuml -tpng -o ../uml/ 02-clases.puml
```

Luego, en el informe, cada bloque PlantUML de §3 puede reemplazarse por la imagen exportada, por ejemplo:

```markdown
![Diagrama 2 — Clases](../uml/02-clases.png)
```

Los bloques `@startuml ... @enduml` ya están embebidos en el informe (§3.1 a §3.9) como respaldo textual y para renderizado directo en visores de Markdown que soporten PlantUML.

---

**Fin del informe de modelado UML.** Este documento está listo para ser presentado como parte del primer avance (Avance 1, H1–H4) el lunes 14/12/2026.