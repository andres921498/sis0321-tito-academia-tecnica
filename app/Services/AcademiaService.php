<?php

namespace App\Services;

use App\Exceptions\BusinessException;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class AcademiaService
{
    public function listarCursos(): array
    {
        return DB::select('SELECT * FROM v_ocupacion ORDER BY nombre ASC');
    }

    public function resumen(): array
    {
        $row = DB::selectOne('SELECT * FROM v_resumen');
        return [
            'cursos_en_alerta' => (int) $row->cursos_en_alerta,
            'brecha_total_plazas' => (int) $row->brecha_total_plazas,
            'total_cursos' => (int) $row->total_cursos,
            'total_ocupadas' => (int) $row->total_ocupadas,
        ];
    }

    public function alertas(): array
    {
        return DB::select('SELECT * FROM v_alertas ORDER BY brecha DESC, nombre ASC');
    }

    // ---------------------------------------------------------------- Estudiante

    public function listarEstudiantes(): array
    {
        return DB::select('SELECT id, cedula, nombre, email FROM estudiante ORDER BY cedula ASC');
    }

    public function estudiantePorCedula(string $cedula): ?object
    {
        return DB::selectOne('SELECT id, cedula, nombre, email FROM estudiante WHERE cedula = ?', [$cedula]);
    }

    public function crearEstudiante(string $cedula, string $nombre, string $email): string
    {
        $cedula = trim($cedula);
        $nombre = trim($nombre);
        $email = trim($email);

        if ($cedula === '' || $nombre === '' || $email === '') {
            throw new BusinessException('campos_requeridos', 'Cédula, nombre y correo son obligatorios.', 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessException('email_invalido', 'El correo electrónico no es válido.', 400);
        }
        if (DB::table('estudiante')->where('cedula', $cedula)->exists()) {
            throw new BusinessException('cedula_duplicada', 'Ya existe un estudiante con esa cédula.', 409);
        }
        if (DB::table('estudiante')->where('email', $email)->exists()) {
            throw new BusinessException('email_duplicado', 'Ya existe un estudiante con ese correo.', 409);
        }

        $id = (string) Str::uuid();

        try {
            DB::table('estudiante')->insert([
                'id' => $id,
                'cedula' => $cedula,
                'nombre' => $nombre,
                'email' => $email,
                'created_at' => DB::raw('CURRENT_TIMESTAMP'),
            ]);
        } catch (QueryException $e) {
            throw new BusinessException('estudiante_no_creado', 'No se pudo crear el estudiante.', 409);
        }

        return $id;
    }

    public function actualizarEstudiante(string $id, string $cedula, string $nombre, string $email): void
    {
        if (!DB::table('estudiante')->where('id', $id)->exists()) {
            throw new BusinessException('estudiante_inexistente', 'Estudiante no encontrado.', 404);
        }

        $cedula = trim($cedula);
        $nombre = trim($nombre);
        $email = trim($email);

        if ($cedula === '' || $nombre === '' || $email === '') {
            throw new BusinessException('campos_requeridos', 'Cédula, nombre y correo son obligatorios.', 400);
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new BusinessException('email_invalido', 'El correo electrónico no es válido.', 400);
        }
        if (DB::table('estudiante')->where('cedula', $cedula)->where('id', '!=', $id)->exists()) {
            throw new BusinessException('cedula_duplicada', 'Ya existe un estudiante con esa cédula.', 409);
        }
        if (DB::table('estudiante')->where('email', $email)->where('id', '!=', $id)->exists()) {
            throw new BusinessException('email_duplicado', 'Ya existe un estudiante con ese correo.', 409);
        }

        DB::table('estudiante')->where('id', $id)->update([
            'cedula' => $cedula,
            'nombre' => $nombre,
            'email' => $email,
        ]);
    }

    public function eliminarEstudiante(string $id): void
    {
        if (!DB::table('estudiante')->where('id', $id)->exists()) {
            throw new BusinessException('estudiante_inexistente', 'Estudiante no encontrado.', 404);
        }
        if (DB::table('inscripcion')->where('estudiante_id', $id)->exists()) {
            throw new BusinessException(
                'estudiante_con_inscripciones',
                'No se puede eliminar: el estudiante tiene inscripciones registradas.',
                409
            );
        }

        DB::table('estudiante')->where('id', $id)->delete();
    }

    // -------------------------------------------------------------------- Curso

    public function crearCurso(string $nombre, int $capacidad, ?int $minimoApertura): array
    {
        $this->validarCurso($nombre, $capacidad, $minimoApertura);

        $id = (string) Str::uuid();

        try {
            DB::table('curso')->insert([
                'id' => $id,
                'nombre' => trim($nombre),
                'capacidad' => $capacidad,
                'minimo_apertura' => $minimoApertura,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (QueryException $e) {
            throw new BusinessException('nombre_duplicado', 'Ya existe un curso con ese nombre.', 409);
        }

        return ['id' => $id, 'resumen' => $this->resumen()];
    }

    public function obtenerCurso(string $id): ?object
    {
        return DB::selectOne('SELECT * FROM curso WHERE id = ?', [$id]);
    }

    public function actualizarCurso(string $id, string $nombre, int $capacidad, ?int $minimoApertura): void
    {
        if (!$this->obtenerCurso($id)) {
            throw new BusinessException('curso_inexistente', 'Curso no encontrado.', 404);
        }

        $this->validarCurso($nombre, $capacidad, $minimoApertura);

        if (DB::table('curso')->where('nombre', trim($nombre))->where('id', '!=', $id)->exists()) {
            throw new BusinessException('nombre_duplicado', 'Ya existe un curso con ese nombre.', 409);
        }

        $ocupadas = (int) DB::selectOne(
            'SELECT COUNT(*) AS total FROM inscripcion i LEFT JOIN baja b ON b.inscripcion_id = i.id WHERE i.curso_id = ? AND b.id IS NULL',
            [$id]
        )->total;

        if ($ocupadas > $capacidad) {
            throw new BusinessException(
                'capacidad_insuficiente',
                "El curso tiene {$ocupadas} plazas ocupadas; la capacidad no puede ser menor.",
                409
            );
        }

        DB::table('curso')->where('id', $id)->update([
            'nombre' => trim($nombre),
            'capacidad' => $capacidad,
            'minimo_apertura' => $minimoApertura,
            'updated_at' => now(),
        ]);
    }

    public function configurarMinimo(string $cursoId, ?int $minimoApertura): void
    {
        $curso = DB::selectOne('SELECT id, capacidad FROM curso WHERE id = ?', [$cursoId]);
        if (!$curso) {
            throw new BusinessException('curso_inexistente', 'Curso no encontrado.', 404);
        }
        if ($minimoApertura !== null && ($minimoApertura < 0 || $minimoApertura > $curso->capacidad)) {
            throw new BusinessException('minimo_invalido', 'El mínimo debe estar entre 0 y la capacidad.', 400);
        }

        DB::table('curso')->where('id', $cursoId)->update([
            'minimo_apertura' => $minimoApertura,
            'updated_at' => now(),
        ]);
    }

    public function eliminarCurso(string $id): void
    {
        if (!$this->obtenerCurso($id)) {
            throw new BusinessException('curso_inexistente', 'Curso no encontrado.', 404);
        }
        if (DB::table('inscripcion')->where('curso_id', $id)->exists()) {
            throw new BusinessException(
                'curso_con_inscripciones',
                'No se puede eliminar: el curso tiene inscripciones registradas.',
                409
            );
        }

        DB::table('curso')->where('id', $id)->delete();
    }

    private function validarCurso(string $nombre, int $capacidad, ?int $minimoApertura): void
    {
        if (trim($nombre) === '') {
            throw new BusinessException('nombre_requerido', 'El nombre del curso es obligatorio.', 400);
        }
        if ($capacidad <= 0) {
            throw new BusinessException('capacidad_invalida', 'La capacidad debe ser mayor a cero.', 400);
        }
        if ($minimoApertura !== null && ($minimoApertura < 0 || $minimoApertura > $capacidad)) {
            throw new BusinessException('minimo_invalido', 'El mínimo debe estar entre 0 y la capacidad.', 400);
        }
    }

    // ------------------------------------------------------------- Inscripción

    public function inscribir(string $cursoId, string $cedula): void
    {
        DB::transaction(function () use ($cursoId, $cedula): void {
            $curso = DB::selectOne('SELECT id, nombre, capacidad FROM curso WHERE id = ? FOR UPDATE', [$cursoId]);
            if (!$curso) {
                throw new BusinessException('curso_inexistente', 'Curso no encontrado.', 404);
            }

            $estudiante = DB::selectOne('SELECT id, nombre FROM estudiante WHERE cedula = ?', [$cedula]);
            if (!$estudiante) {
                throw new BusinessException(
                    'estudiante_inexistente',
                    "No existe un estudiante con la cédula «{$cedula}».",
                    404
                );
            }

            $duplicada = DB::selectOne(
                'SELECT i.id FROM inscripcion i LEFT JOIN baja b ON b.inscripcion_id = i.id
                 WHERE i.curso_id = ? AND i.estudiante_id = ? AND b.id IS NULL',
                [$cursoId, $estudiante->id]
            );
            if ($duplicada) {
                throw new BusinessException(
                    'inscripcion_duplicada',
                    'El estudiante ya está inscrito en este curso.',
                    409
                );
            }

            $ocupadas = (int) DB::selectOne(
                'SELECT COUNT(*) AS total FROM inscripcion i LEFT JOIN baja b ON b.inscripcion_id = i.id WHERE i.curso_id = ? AND b.id IS NULL',
                [$cursoId]
            )->total;

            if ($ocupadas >= (int) $curso->capacidad) {
                throw new BusinessException(
                    'cupo_lleno',
                    "El curso «{$curso->nombre}» tiene {$ocupadas} de {$curso->capacidad} plazas ocupadas.",
                    409
                );
            }

            DB::table('inscripcion')->insert([
                'id' => (string) Str::uuid(),
                'curso_id' => $cursoId,
                'estudiante_id' => $estudiante->id,
                'fecha_inscripcion' => DB::raw('CURRENT_TIMESTAMP'),
            ]);
        });
    }

    public function listarInscripciones(?string $cedula = null): array
    {
        $sql = 'SELECT i.id, c.nombre AS curso, e.cedula, e.nombre AS estudiante,
                       i.fecha_inscripcion, (b.id IS NOT NULL) AS dada_de_baja,
                       b.motivo, b.fecha_baja
                FROM inscripcion i
                JOIN curso c ON c.id = i.curso_id
                JOIN estudiante e ON e.id = i.estudiante_id
                LEFT JOIN baja b ON b.inscripcion_id = i.id';

        $params = [];
        if ($cedula !== null) {
            $sql .= ' WHERE e.cedula = ?';
            $params[] = $cedula;
        }
        $sql .= ' ORDER BY i.fecha_inscripcion DESC';

        return DB::select($sql, $params);
    }

    // ------------------------------------------------------------------- Baja

    public function darBaja(string $inscripcionId, string $motivo, ?string $cedula = null): void
    {
        DB::transaction(function () use ($inscripcionId, $motivo, $cedula): void {
            $sql = 'SELECT i.id FROM inscripcion i WHERE i.id = ?';
            $params = [$inscripcionId];

            if ($cedula !== null) {
                $sql .= ' AND i.estudiante_id = (SELECT id FROM estudiante WHERE cedula = ?)';
                $params[] = $cedula;
            }
            $sql .= ' FOR UPDATE';

            $inscripcion = DB::selectOne($sql, $params);
            if (!$inscripcion) {
                throw new BusinessException('inscripcion_inexistente', 'Inscripción no encontrada.', 404);
            }

            $baja = DB::selectOne('SELECT id FROM baja WHERE inscripcion_id = ?', [$inscripcionId]);
            if ($baja) {
                throw new BusinessException('baja_duplicada', 'La inscripción ya fue dada de baja.', 409);
            }

            DB::table('baja')->insert([
                'id' => (string) Str::uuid(),
                'inscripcion_id' => $inscripcionId,
                'fecha_baja' => DB::raw('CURRENT_TIMESTAMP'),
                'motivo' => $motivo,
            ]);
        });
    }

    public function listarBajas(): array
    {
        return DB::select(
            'SELECT b.id, b.motivo, b.fecha_baja, e.cedula, e.nombre AS estudiante, c.nombre AS curso
             FROM baja b
             JOIN inscripcion i ON i.id = b.inscripcion_id
             JOIN estudiante e ON e.id = i.estudiante_id
             JOIN curso c ON c.id = i.curso_id
             ORDER BY b.fecha_baja DESC'
        );
    }
}
