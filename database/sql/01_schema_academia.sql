-- ============================================================================
-- Esquema relacional: Academia Técnica — cupos y apertura de cursos
-- Stack: PostgreSQL 18.7 | Laravel 13 | Patrón Saldo–Umbral–Alerta (SUA)
-- ============================================================================

-- Tabla 1: curso (maestro)
CREATE TABLE curso (
    id              UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    nombre          VARCHAR(150) NOT NULL UNIQUE,
    capacidad       INTEGER NOT NULL CHECK (capacidad > 0),
    minimo_apertura INTEGER NULL CHECK (minimo_apertura IS NULL OR (minimo_apertura >= 0 AND minimo_apertura <= capacidad)),
    created_at      TIMESTAMP NOT NULL DEFAULT now(),
    updated_at      TIMESTAMP NOT NULL DEFAULT now()
);

-- Tabla 2: estudiante (actor que se inscribe)
CREATE TABLE estudiante (
    id      UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    cedula  VARCHAR(20) NOT NULL UNIQUE,
    nombre  VARCHAR(150) NOT NULL,
    email   VARCHAR(150) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT now()
);

-- Tabla 3: inscripcion (evento que suma)
CREATE TABLE inscripcion (
    id               UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    curso_id         UUID NOT NULL REFERENCES curso(id) ON DELETE RESTRICT,
    estudiante_id    UUID NOT NULL REFERENCES estudiante(id) ON DELETE RESTRICT,
    fecha_inscripcion TIMESTAMP NOT NULL DEFAULT now(),
    CONSTRAINT chk_fecha_inscripcion_valida CHECK (fecha_inscripcion <= now())
);

CREATE INDEX idx_inscripcion_curso ON inscripcion(curso_id);
CREATE INDEX idx_inscripcion_estudiante ON inscripcion(estudiante_id);

-- Tabla 3: baja (evento que resta)
CREATE TABLE baja (
    id          UUID PRIMARY KEY DEFAULT gen_random_uuid(),
    inscripcion_id UUID NOT NULL UNIQUE REFERENCES inscripcion(id) ON DELETE RESTRICT,
    fecha_baja   TIMESTAMP NOT NULL DEFAULT now(),
    motivo       VARCHAR(200) NOT NULL,
    CONSTRAINT chk_fecha_baja_valida CHECK (fecha_baja <= now())
);

CREATE INDEX idx_baja_inscripcion ON baja(inscripcion_id);

-- ============================================================================
-- Vistas derivadas (saldo no se almacena: RN-01)
-- ============================================================================

-- v_ocupacion: saldo derivado por curso (inscripciones - bajas)
CREATE OR REPLACE VIEW v_ocupacion AS
SELECT
    c.id,
    c.nombre,
    c.capacidad,
    c.minimo_apertura,
    COUNT(i.id) AS inscripciones,
    COUNT(b.id) AS bajas,
    (COUNT(i.id) - COUNT(b.id)) AS ocupadas,
    (c.capacidad - (COUNT(i.id) - COUNT(b.id))) AS cupos_disponibles
FROM curso c
LEFT JOIN inscripcion i ON i.curso_id = c.id
LEFT JOIN baja b ON b.inscripcion_id = i.id
GROUP BY c.id, c.nombre, c.capacidad, c.minimo_apertura;

-- v_alertas: cursos bajo el mínimo de apertura (alerta estricta: ocupadas < minimo)
CREATE OR REPLACE VIEW v_alertas AS
SELECT
    id,
    nombre,
    capacidad,
    minimo_apertura,
    inscripciones,
    bajas,
    ocupadas,
    (minimo_apertura - ocupadas) AS brecha
FROM v_ocupacion
WHERE minimo_apertura IS NOT NULL
  AND ocupadas < minimo_apertura
ORDER BY brecha DESC, nombre ASC;

-- v_resumen: resumen global del panel
CREATE OR REPLACE VIEW v_resumen AS
SELECT
    COUNT(*) FILTER (WHERE minimo_apertura IS NOT NULL AND ocupadas < minimo_apertura) AS cursos_en_alerta,
    COALESCE(SUM(brecha), 0) AS brecha_total_plazas,
    COUNT(*) AS total_cursos,
    SUM(ocupadas) AS total_ocupadas
FROM v_ocupacion;

COMMENT ON TABLE curso IS 'Maestro de cursos con capacidad y umbral de apertura.';
COMMENT ON TABLE inscripcion IS 'Evento que suma una plaza ocupada.';
COMMENT ON TABLE baja IS 'Evento que resta una plaza ocupada (único por inscripción).';
COMMENT ON VIEW v_ocupacion IS 'Saldo derivado: ocupadas = inscripciones - bajas. No se almacena ni se edita a mano.';
COMMENT ON VIEW v_alertas IS 'Cursos con ocupadas < minimo_apertura (igualdad no alerta).';
COMMENT ON VIEW v_resumen IS 'Resumen global: cursos en alerta y brecha total.';
