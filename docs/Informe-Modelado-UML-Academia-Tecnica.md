# Informe completo - Academia Técnica: cupos y apertura de cursos

**Proyecto individual:** Academia Técnica - cupos y apertura de cursos  
**Código de proyecto asignado:** P-01  
**Asignatura:** SIS-0321 Sistemas de Información II  
**Docente:** Msc. Lic. Andrés Grover Albino Chambi  
**Estudiante:** Cristhian Miguel Andres Tito Coapo  
**Patrón:** Saldo-Umbral-Alerta (SUA)  
**Metodología:** ABP + Scrum personal (9 sprints)  
**Stack:** Laravel 13 sobre PHP 8.4, PostgreSQL 18.7, Docker Compose  
**Arquitectura:** MVC (Modelo-Vista-Controlador), NO Clean Architecture  
**Estado:** Completado (H1 a H8, sprints 1 a 9)

---

## 1. Introducción

El sistema permite a un coordinador académico registrar cursos con su capacidad y su mínimo de apertura, inscribir estudiantes, dar de bajas inscripciones, y saber en todo momento qué cursos están por debajo del mínimo de inscritos (necesitan difusión para poder abrirse).

**La pregunta base del producto es:** ¿Qué cursos necesitan difusión HOY para asegurar su apertura?

El sistema aplica el patrón **Saldo-Umbral-Alerta (SUA)**:

- **Saldo derivado:** `plazas ocupadas = inscripciones - bajas` (nunca se almacena ni se edita a mano).
- **Umbral configurable:** `minimo_apertura` por curso.
- **Alerta estricta:** se alerta solo si `ocupadas < minimo_apertura`. La igualdad **no** alerta.
- **Brecha:** `minimo_apertura - ocupadas`.

### Actores (vistas simuladas, sin login completo)

| Actor | Vista | Qué puede hacer |
|---|---|---|
| Coordinador Académico (gestor) | `/gestor` | Resumen H8, ocupación, alertas, CRUD de cursos, CRUD de estudiantes, inscripciones y bajas; tarjetas de sección, filtros de búsqueda, ordenamiento por columnas, exportar CSV por tabla. |
| Estudiante | `/estudiante?cedula=...` | Elegir estudiante con "Actuar como", ver sus inscripciones, inscribirse en un curso; filtros en mis inscripciones. |

El cambio de actor se simula con un parámetro en la URL (`/estudiante?cedula=1000003`), por lo que cambiar de actor es una sola petición GET. El **estudiante no registra bajas**: solo consulta su estado y se inscribe; las bajas son exclusivas del gestor. El cambio de actor debe esperar al botón "Actuar como" (no es inmediato al seleccionar en el desplegable).

---

## 2. Las cinco reglas de negocio (RN-01 a RN-05)

| Regla | Enunciado |
|---|---|
| **RN-01** | Saldo derivado. El saldo se calcula desde los eventos; no se almacena ni se edita. |
| **RN-02** | Rechazo. La operación inválida se rechaza con mensaje claro y no altera el saldo. |
| **RN-03** | Cantidad válida. Cantidades mayores a cero; sin fechas imposibles. |
| **RN-04** | Alerta estricta. Comparación estricta: igual al umbral = sin alerta. |
| **RN-05** | Sin umbral, sin alerta. Registro con umbral NULL no genera alerta hasta configurarlo. |

---

## 3. Historias de usuario H1 a H8

| ID | Historia | Prioridad | Estado |
|---|---|---|---|
| **H1** | Como coordinador, quiero registrar un curso con nombre, capacidad y mínimo opcional para tener el maestro de cursos. | Alta | Done |
| **H2** | Como coordinador, quiero inscribir un estudiante en un curso para aumentar la ocupación. | Alta | Done |
| **H3** | Como coordinador, quiero dar de baja una inscripción para corregir la ocupación. | Alta | Done |
| **H4** | Como coordinador, quiero consultar la ocupación derivada de un curso para saber el saldo real. | Alta | Done |
| **H5** | Como coordinador, quiero configurar el mínimo de apertura por curso para definir el umbral. | Media | Done |
| **H6** | Como coordinador, quiero consultar alertas con brecha para saber qué cursos están bajo mínimo. | Media | Done |
| **H7** | Como coordinador, quiero ver un panel ordenado por brecha descendente para priorizar la difusión. | Media | Done |
| **H8** | Como coordinador, quiero un resumen que responda la pregunta base para decidir hoy. | Media | Done |

### Casos de uso (CU1 a CU9)

- **CU1:** Registrar curso (maestro) - Coordinador
- **CU2:** Inscribirse en un curso (evento que suma) - Estudiante (y CA en nombre del estudiante)
- **CU3:** Dar de baja inscripción (evento que resta) - Coordinador
- **CU4:** Validar cupo disponible (incluido obligatoriamente en CU2)
- **CU5:** Consultar ocupación de un curso (saldo derivado) - Coordinador
- **CU6:** Configurar mínimo de apertura (umbral) - Coordinador
- **CU7:** Consultar alertas con brecha - Coordinador
- **CU8:** Ver panel y resumen - Coordinador
- **CU9:** Consultar mis inscripciones - Estudiante

Relaciones:
- CA → CU1, CU3, CU5, CU6, CU7, CU8
- E → CU2, CU9
- CA → CU2 (inscribe en nombre del estudiante)
- CU2 ..> CU4 : «include» (validación de cupo lleno es obligatoria y reutilizada)
- CU3 ..> CU4 : «include» (validación de baja inválida)

---

## 4. Arquitectura MVC

Este proyecto usa **MVC (Laravel)**, no Clean Architecture. Las dependencias van desde la entrada HTTP hacia el servicio de dominio y la base de datos, en un solo sentido de arriba hacia abajo.

```
Presentation (web.php, api.php, Controladores, Vistas Blade)
          ↓
Application (AcademiaService - casos de uso SUA)
          ↓
Domain (Modelos: Curso, Inscripcion, Baja + reglas RN-01 a RN-05)
          ↓
Infrastructure (migraciones, seeders, vistas SQL, PostgreSQL 18.7)
```

El Dominio no conoce Presentation ni Infrastructure. Cada capa tiene colores distintivos en el diagrama de paquetes.

---

## 5. Modelo de dominio (clases)

```
Curso: id (UUID), nombre (único), capacidad, minimo_apertura (opcional/NULL)
Estudiante: id (UUID interno), cedula (VARCHAR(20) UNIQUE, clave pública), nombre, email
Inscripcion: id, curso_id, estudiante_id, fecha_inscripcion  (evento que suma)
Baja: id, inscripcion_id, fecha_baja, motivo                (evento que resta)
```

Relaciones:
- Curso "1" *-- "1..*" Inscripcion : registra
- Estudiante "1" -- "0..*" Inscripcion : realiza
- Inscripcion "1" -- "0..1" Baja : tiene

**Nota importante (RN-01):** La existencia (plazas ocupadas) NO es un atributo. Se deriva de los eventos.

---

## 6. Base de datos

### Vistas SQL

| Vista | Propósito |
|---|---|
| `v_ocupacion` | `ocupadas = inscripciones - bajas` por curso (saldo derivado, RN-01) |
| `v_alertas` | Cursos con `ocupadas < minimo_apertura` y su brecha (H6) |
| `v_resumen` | `cursos_en_alerta`, `brecha_total_plazas`, `total_cursos`, `total_ocupadas` (H8) |

### Migraciones
- `curso`, `estudiante`, `inscripcion`, `baja` con claves foráneas y restricciones.
- `estudiante.cedula` es `VARCHAR(20) UNIQUE` (clave pública, memorable: 1000001-1000010, 4937316).
- No se usa `$table->check()`; se usa `DB::statement` para restricciones.
- `estudiante.id` permanece como UUID interno; `cedula` es la clave pública.

### Seeder
- Carga el dataset dorado **solo cuando la tabla `estudiante` tiene 0 filas** (guard contra sobrescribir datos de usuario).
- No borra datos en rebuilds; preserva los datos existentes.

---

## 7. Endpoints API

| Método | Ruta | Propósito |
|---|---|---|
| POST | `/api/cursos` | Registrar curso (H1) |
| POST | `/api/inscripciones` | Registrar inscripción usando `estudiante_cedula` (H2) |
| POST | `/api/inscripciones/{id}/baja` | Registrar baja (H3, solo gestor) |
| GET | `/api/cursos` | Ocupación derivada por curso (H4) |
| PATCH | `/api/cursos/{id}/minimo` | Configurar umbral de apertura (H5) |
| GET | `/api/alertas` | Alertas con brecha; igualdad y NULL no alertan (H6) |
| GET | `/` y `/api/resumen` | Panel y resumen ordenados por brecha (H7-H8) |
| GET | `/api/estudiantes` | Listar estudiantes |
| POST | `/api/estudiantes` | Crear estudiante (`cedula`, `nombre`, `email`) |
| PATCH | `/api/estudiantes/{id}` | Editar estudiante |
| DELETE | `/api/estudiantes/{id}` | Eliminar estudiante sin inscripciones |
| PATCH | `/api/cursos/{id}` | Editar curso |
| DELETE | `/api/cursos/{id}` | Eliminar curso sin inscripciones |
| GET | `/api/inscripciones?cedula=...` | Listar inscripciones (filtrables por cédula) |
| GET | `/api/bajas` | Historial de bajas |
| GET | `/salud` | Health check (app + postgres version) |

Los errores de negocio se devuelven como `application/problem+json` con `type`, `title`, `status` y `detail`.

---

## 8. Interfaz de usuario

### Diseño
- **Futurista dark dashboard**, fondo oscuro (`#0b1224`), bordes luminosos cyan/violeta.
- **Layout full-width**, diseño unificado en toda la página.
- **Sin comentarios de proyecto/explicativos en la UI.**
- **Sin botones redundantes.**
- **Interacciones inmediatas** (fetch + re-render + toast, sin `location.reload` ni recargas lentas).

### Vistas del gestor (`/gestor`)
- **KPIs** (alertas, brecha, ocupación, ocupadas, cupos, cursos, bajas, umbrales) con anillo de ocupación.
- **Tarjetas de sección** (Cursos, Estudiantes, Inscripciones, Bajas) para entrar directo sin scroll largo; cada una con ícono, título y contador de registros; solo una sección visible a la vez; sección por defecto "Cursos".
- **Tablas con búsqueda/filtro** para edición directa (listar todo o filtrar uno).
- **Ordenamiento de columnas** clickeable (▲▼).
- **Exportar CSV** por tabla (cursos, estudiantes, inscripciones, bajas) con BOM UTF-8.
- **Dropdowns custom** con estilo oscuro futurista (sin selects nativos del navegador).
- Acciones: editar, eliminar curso/estudiante, dar de baja inscripción.

### Vista del estudiante (`/estudiante?cedula=...`)
- **Dropdown "Actuar como estudiante"** para cambiar de cédula (11 estudiantes + la activa).
- **KPIs**: mis inscripciones, cursos disponibles, cupos libres, cursos en alerta.
- **Mis inscripciones** con filtro y conteo.
- **Inscribirme en un curso** con dropdown de cursos (llenos deshabilitados).
- **Cursos con cupo** (lista lateral).
- No puede dar de baja (gestor-only).

### Dropdowns custom
Todos los desplegables usan un componente custom (no `<select>` nativo) con:
- Fondo oscuro, bordes luminosos cyan al focus.
- Texto blanco, opciones con hover azul.
- Opción seleccionada con degradado cyan/violeta.
- Opción deshabilitada (cursos llenos) en gris.
- Scrollbar personalizada cyan.
- Cierre automático al hacer clic fuera o al seleccionar.
- Panel fijo con `position: fixed` y `z-index: 99999` para no quedar detrás del contenido ni recortado por la tarjeta.

---

## 9. Los 9 diagramas UML

El orden interno es: estructura (Casos de uso, Clases, Objetos) → dinámica (Secuencia, Actividades, Estados) → implementación (Componentes, Paquetes, Despliegue).

### 3.1. Diagrama 1 - Casos de Uso

**Propósito:** ¿Qué hace el sistema y para quién?

**Actores:** Coordinador Académico (CA), Estudiante (E).

**Casos de uso (CU1-CU9):** CU1 Registrar curso, CU2 Inscribirse en curso, CU3 Dar de baja, CU4 Validar cupo, CU5 Consultar ocupación, CU6 Configurar mínimo, CU7 Consultar alertas, CU8 Ver panel y resumen, CU9 Consultar mis inscripciones.

**Relaciones:** CA → CU1, CU3, CU5, CU6, CU7, CU8, CU2; E → CU2, CU9; CU2 ..> CU4 «include»; CU3 ..> CU4 «include».

```plantuml
@startuml
left to right direction
actor "Coordinador Acad�mico" as CA
actor "Estudiante" as E
rectangle "AcademiaTecnica" {
  usecase "Registrar curso" as CU1
  usecase "Inscribirse en curso" as CU2
  usecase "Dar de baja" as CU3
  usecase "Validar cupo" as CU4
  usecase "Consultar ocupaci�n" as CU5
  usecase "Configurar m�nimo" as CU6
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

**Punto clave:** "Validar cupo" es «include» porque es obligatorio y reutilizado, no opcional.

### 3.2. Diagrama 2 - Clases

**Propósito:** ¿Cuál es la estructura estática del dominio?

**Clases:** Curso, Estudiante, Inscripcion, Baja.

**Relaciones:** Curso 1-* Inscripcion; Estudiante 1-0..* Inscripcion; Inscripcion 1-0..1 Baja.

**Nota (RN-01):** La existencia (plazas ocupadas) NO es un atributo; se deriva de los eventos.

```plantuml
@startuml
skinparam classAttributeIconSize 0
hide empty members
class Curso { id : UUID; nombre : String; capacidad : Integer; minimo_apertura : Integer [0..1] }
class Estudiante { id : UUID; cedula : String; nombre : String; email : String }
class Inscripcion { id : UUID; curso_id : UUID; estudiante_id : UUID; fecha : DateTime }
class Baja { id : UUID; inscripcion_id : UUID; fecha : DateTime; motivo : String }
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

### 3.3. Diagrama 3 - Objetos (Dataset dorado)

**Propósito:** ¿El modelo soporta el escenario real? Valida los tres casos borde.

**Objetos:** 10 estudiantes + 3 cursos:
- Curso A - Excel Avanzado: capacidad 20, mínimo 10, 7 inscripciones → **ALERTA**, brecha 3
- Curso B - Power BI: capacidad 10, mínimo 10, 10 inscripciones → SIN ALERTA (igualdad, RN-04)
- Curso C - Python Básico: capacidad 15, mínimo NULL, 4 inscripciones → SIN ALERTA (sin umbral, RN-05)

**Resumen esperado:** 1 curso en alerta, brecha total 3 plazas.

```plantuml
@startuml
object "curso_A : Curso" as cA { nombre = "Curso A - Excel Avanzado"; capacidad = 20; minimo_apertura = 10 }
object "curso_B : Curso" as cB { nombre = "Curso B - Power BI"; capacidad = 10; minimo_apertura = 10 }
object "curso_C : Curso" as cC { nombre = "Curso C - Python B�sico"; capacidad = 15; minimo_apertura = null }
note bottom of cA : 7 ocupadas, m�n 10 � ALERTA, brecha 3
note bottom of cB : 10 ocupadas, m�n 10 � sin alerta (igualdad)
note bottom of cC : 4 ocupadas, m�n NULL � sin alerta (sin umbral)
@enduml
```

### 3.4. Diagrama 4 - Secuencia

**Escenario A - Estudiante se inscribe (evento que suma con validación de cupo):**

```plantuml
@startuml
actor "Estudiante" as E
participant "Vista (Blade)" as V
participant "Api\InscripcionController" as IC
participant "AcademiaService" as S
database "PostgreSQL" as DB
E -> V : seleccionar curso y enviar inscripci�n
V -> IC : POST /api/inscripciones (curso_id, estudiante_cedula)
IC -> S : inscribir(estudiante_cedula, curso_id)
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
  S --> IC : inscripci�n registrada
  IC --> V : 201 Created
  V --> E : inscripci�n confirmada
end
@enduml
```

**Escenario B - Coordinador da de baja (evento que resta con rechazo):**

```plantuml
@startuml
actor "Coordinador" as C
participant "Vista (Blade)" as V
participant "Api\BajaController" as BC
participant "AcademiaService" as S
database "PostgreSQL" as DB
C -> V : solicitar baja (inscripcion_id, motivo)
V -> BC : POST /api/inscripciones/{id}/baja
BC -> S : darBaja(inscripcion_id, motivo)
S -> DB : BEGIN TRANSACTION
S -> DB : SELECT * FROM inscripcion WHERE id = ? FOR UPDATE
alt inscripci�n no existe
  S --> BC : error inscripcion_inexistente
  BC --> V : 404 problem+json
  V --> C : mensaje "Inscripci�n no encontrada"
else inscripci�n ya tiene baja
  S --> BC : error baja_duplicada
  BC --> V : 409 problem+json
  V --> C : mensaje "La inscripci�n ya fue dada de baja"
else v�lida
  S -> DB : INSERT INTO baja (inscripcion_id, motivo, fecha)
  S -> DB : COMMIT
  S --> BC : baja registrada
  BC --> V : 204 No Content
  V --> C : baja confirmada, saldo recalculado
end
@enduml
```

**Punto clave:** RN-02 no es un CHECK: depende de varias filas (inscripción + baja existente), se resuelve en la capa de negocio dentro de una transacción con bloqueo.

### 3.5. Diagrama 5 - Actividades

**Propósito:** ¿Cómo fluye el proceso de negocio completo?

**Swimlanes:** Coordinador Académico | Sistema | Estudiante

```plantuml
@startuml
|Coordinador| start
:Abre el panel de ocupaci�n;
|Sistema|
:Calcula ocupadas = inscripciones - bajas (v_ocupacion);
:Genera alertas y brechas (v_alertas);
|Coordinador|
if (�Hay cursos en alerta?) then (s�)
  :Decide qu� curso difundir seg�n brecha;
  :Registra curso / da de baja;
  else (no)
  :Contin�a la operaci�n;
endif
|Estudiante|
:Selecciona curso y se inscribe;
|Sistema|
:Valida cupo disponible (v_ocupacion);
if (�Cupo disponible?) then (s�)
  :Registra inscripci�n;
  else (no)
  :Rechaza inscripci�n (cupo lleno);
endif
|Sistema|
:Recalcula saldos y actualiza el panel;
stop
@enduml
```

**Punto clave:** La decisión de difundir es humana; el cálculo es del sistema. Eso es un DSS (Sistema de Apoyo a Decisiones), no un autómata.

### 3.6. Diagrama 6 - Estados

**Propósito:** ¿Cómo evoluciona la entidad clave (Curso)?

**Estados:** SinUmbral (mínimo = NULL), EnNivel (ocupadas >= mínimo), BajoMinimo (ocupadas < mínimo, alerta).

**Guardas estrictas:** La igualdad (ocupadas == mínimo) nunca activa la alerta.

```plantuml
@startuml
[*] --> SinUmbral : crear curso (m�nimo = null)
state SinUmbral : m�nimo = null (RN-05)
state EnNivel : ocupadas >= m�nimo
state BajoMinimo : ocupadas < m�nimo (alerta)
SinUmbral --> EnNivel : configurarM�nimo [ocupadas >= m�nimo]
SinUmbral --> BajoMinimo : configurarM�nimo [ocupadas < m�nimo]
EnNivel --> EnNivel : inscripci�n registrada [ocupadas >= m�nimo]
EnNivel --> BajoMinimo : inscripci�n registrada [ocupadas < m�nimo]
BajoMinimo --> EnNivel : inscripci�n registrada [ocupadas >= m�nimo]
BajoMinimo --> BajoMinimo : inscripci�n registrada [ocupadas < m�nimo]
BajoMinimo --> BajoMinimo : baja registrada [ocupadas < m�nimo]
BajoMinimo --> EnNivel : baja registrada [ocupadas >= m�nimo]
@enduml
```

### 3.7. Diagrama 7 - Componentes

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

### 3.8. Diagrama 8 - Paquetes (Arquitectura MVC)

**Propósito:** ¿Cómo se organizan las capas del software?

**Paquetes:** Presentation, Application, Domain, Infrastructure. Regla de dependencia: cada capa solo conoce a la capa inmediatamente inferior.

```plantuml
@startuml
skinparam monochrome false
skinparam shadowing false
title Arquitectura MVC - Academia T�cnica
top to bottom direction
package "Presentation\n(Rutas, Controladores, Vistas Blade)" #E8F5E9 {
  class "web.php / api.php" as Rutas
  class "Controladores" as Ctrl
  class "Vistas Blade" as Vistas
}
package "Application\n(Servicio de dominio SUA)" #FFF9C4 {
  class "AcademiaService" as Svc
}
package "Domain\n(Modelos y reglas RN-01 a RN-05)" #E3F2FD {
  class "Curso" as Curso
  class "Inscripcion" as Inscripcion
  class "Baja" as Baja
}
package "Infrastructure\n(Migraciones, vistas SQL, PostgreSQL 18.7)" #FCE4EC {
  class "Migraciones" as Mig
  class "Seeders" as Seed
  class "v_ocupacion / v_alertas / v_resumen" as VistasSQL
  database "PostgreSQL 18.7" as DB
}
Rutas ..> Svc : usa
Ctrl ..> Svc : prepara datos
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
@enduml
```

### 3.9. Diagrama 9 - Despliegue

**Propósito:** ¿Cómo se despliega el sistema?

**Nodos:** PC del coordinador (navegador) → Host con Docker Engine → Contenedor `app` (Laravel + PHP 8.4, :8080) y Contenedor `db` (PostgreSQL 18.7, :5432 red interna) → Volumen `pgdata` para persistencia.

```plantuml
@startuml
skinparam shadowing false
node "PC del coordinador\n(navegador)" as PC {
  artifact "Navegador web\nhttp://127.0.0.1:8080" as Browser
}
node "Host\nDocker Engine + compose" as HOST {
  node "Contenedor �app�\nLaravel 13 + PHP 8.4\n:8080" as APP {
    artifact "artisan serve\npublic/index.php" as Laravel
  }
  node "Contenedor �db�\nPostgreSQL 18.7-trixie\n:5432 (red interna)" as DB {
    artifact "PostgreSQL 18.7\nBD �academia�" as PG
    database "pgdata (volumen)" as VOL
  }
}
Browser --> Laravel : HTTP\n127.0.0.1:8080
Laravel --> PG : Query Builder\ndb:5432 (red interna)
PG --> VOL : persistencia
@enduml
```

El puerto 5432 se publica en `localhost:5432` para DBeaver. Publicación solo en loopback (127.0.0.1).

---

## 10. Dataset dorado (tres casos borde)

| Curso | Capacidad | Mínimo | Inscripciones | Bajas | Ocupadas | Alerta | Brecha |
|-------|-----------|--------|---------------|-------|----------|--------|--------|
| Curso A - Excel Avanzado | 20 | 10 | 7 | 0 | 7 | **SÍ** | 3 |
| Curso B - Power BI | 10 | 10 | 10 | 0 | 10 | NO (igualdad) | 0 |
| Curso C - Python Básico | 15 | NULL | 4 | 0 | 4 | NO (sin umbral) | 0 |

**Resumen esperado:** `{"cursos_en_alerta":1,"brecha_total_plazas":3,"total_cursos":3,"total_ocupadas":21}`

Restaurar dataset: `docker compose exec app php artisan db:seed --force` (solo si la base está vacía; si hay datos de usuario, los conserva).

---

## 11. Trazabilidad H1-H8 con diagramas UML

| Historia | Caso de uso | Diagramas que la sustentan | Tablas / vistas |
|---|---|---|---|
| H1 Alta de maestro y duplicado | CU1 | Casos de uso, Clases | `curso` |
| H2 Evento que suma y cupo lleno | CU2, CU4 | Casos de uso, Clases, Secuencia | `inscripcion`, `v_ocupacion` |
| H3 Evento que resta y rechazo | CU3 | Casos de uso, Clases, Secuencia, Estados | `baja`, `v_ocupacion` |
| H4 Saldo derivado | CU4, CU5 | Clases (RN-01), Objetos | `v_ocupacion` |
| H5 Umbral de apertura | CU6 | Casos de uso, Estados | `curso.minimo_apertura` |
| H6 Alertas con brecha | CU7 | Casos de uso, Estados | `v_alertas` |
| H7 Panel ordenado por brecha | CU8 | Actividades, Componentes | `v_alertas` ordenado |
| H8 Resumen pregunta base | CU8 | Actividades, Componentes | `v_resumen` |

---

## 12. Ejecución rápida

Solo se requiere Docker con Compose (no PHP, Composer ni PostgreSQL en la máquina):

```bash
git clone https://github.com/andres921498/sis0321-tito-academia-tecnica.git
cd sis0321-tito-academia-tecnica
docker compose up -d --build
```

Verificar:
```bash
curl http://127.0.0.1:8080/salud
curl http://127.0.0.1:8080/api/resumen
```

URLs:
- Gestor: `http://127.0.0.1:8080/gestor`
- Estudiante: `http://127.0.0.1:8080/estudiante?cedula=1000003`
- PostgreSQL (DBeaver): `localhost:5432`

---

## 13. Evidencias por sprint

| Sprint | Enfoque | Evidencia |
|---|---|---|
| Sprint 1 | H1-H4 (corte vertical SUA) | `docs/evidencias/avance1-h1-h4.md` |
| Sprint 2 | H5-H8 (reglas de decisión) | `docs/evidencias/avance2-h5-h8.md` |
| Sprint 3 | Vistas CRUD | `docs/evidencias/avance3-vistas-crud.md` |
| Sprint 4 | Ajustes front | `docs/evidencias/avance4-ajustes-front.md` |
| Sprint 5 | Dashboard | `docs/evidencias/avance5-dashboard.md` |
| Sprint 6 | Ancho y seed | `docs/evidencias/avance6-ancho-y-seed.md` |
| Sprint 7 | Combos y filtros | `docs/evidencias/avance7-combos-filtros.md` |
| Sprint 8 | Exportación CSV y ordenamiento | `docs/evidencias/avance8-exportacion-ordenamiento.md` |
| Sprint 9 | Tarjetas de sección | `docs/evidencias/avance9-tarjetas-seccion.md` |

---

## 14. Estructura del repositorio

```
sis0321-tito-academia-tecnica/
  app/
    Http/Controllers/        Controladores web y API
    Models/                  Curso, Estudiante, Inscripcion, Baja
    Services/AcademiaService.php   Reglas SUA y transacciones
    Exceptions/BusinessException.php
  database/
    migrations/              Esquema + vistas v_ocupacion, v_alertas, v_resumen
    seeders/DatabaseSeeder.php   Dataset dorado (solo si vacía)
  resources/views/
    gestor/index.blade.php   Panel del Coordinador Académico
    estudiante/index.blade.php  Vista simulada del Estudiante
    layouts/app.blade.php    Layout oscuro futurista + estilos dropdown
  public/js/academia.js      Operaciones fetch + dropdowns custom
  routes/                    web.php y api.php
  compose.yaml               app + db (puerto 5432 expuesto)
  Dockerfile                 PHP 8.4 + extensiones PostgreSQL
  docker/entrypoint.sh       Arranque y preparación (seed solo si vacía)
  docs/
    Informe-Modelado-UML-Academia-Tecnica.md   Este informe
    models-uml/                Diagramas PlantUML .puml (01 a 09)
    scrum/                     Product backlog, sprints 1-9, guía Trello
    evidencias/                Avance 1 a 9
    instrucciones/             Docs del docente
  README.md                  Documentación consolidada
```

---

## 15. Declaración de uso de IA

| Herramienta | Propósito | Alcance |
|---|---|---|
| Asistente de IA (OpenCode) | Apoyo en redacción, revisión de código y generación de documentación | Borradores de README, artefactos Scrum y diagramas PlantUML; el estudiante revisó, ejecutó y validó cada resultado |
| Laravel Artisan | Migraciones, semilla y pruebas | Ejecución del esquema, del dataset dorado y de PHPUnit dentro de Docker |
| PlantUML | Renderizado de diagramas | Exportación de `.puml` a PNG/SVG |
| PostgreSQL 18.7 en Docker | Verificación de la base real | Consultas a las vistas y comprobación del saldo posterior a cada rechazo |

Todo el código y las pruebas fueron ejecutados contra la pila real. Las decisiones de negocio, la verificación de los resultados y la sustentación son responsabilidad del estudiante.

---

**Fin del informe completo.** Este documento cubre todo el proyecto (H1 a H8, sprints 1 a 9) y está listo para presentar.
