<?php

namespace App\Services;

use App\Exceptions\BusinessException;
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

    public function listarEstudiantes(): array
    {
        return DB::select('SELECT cedula, nombre FROM estudiante ORDER BY cedula ASC');
    }

    public function crearCurso(string $nombre, int $capacidad, ?int $minimoApertura): array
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

        try {
            DB::table('curso')->insert([
                'id' => (string) Str::uuid(),
                'nombre' => $nombre,
                'capacidad' => $capacidad,
                'minimo_apertura' => $minimoApertura,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Illuminate\Database\QueryException $e) {
            if (str_contains($e->getMessage(), 'curso_nombre_unique') || str_contains($e->getMessage(), 'unique')) {
                throw new BusinessException('nombre_duplicado', 'Ya existe un curso con ese nombre.', 409);
            }
            throw $e;
        }

        return $this->resumen();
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

            $ocupadas = (int) DB::selectOne(
                'SELECT COUNT(*) AS total FROM inscripcion i LEFT JOIN baja b ON b.inscripcion_id = i.id WHERE i.curso_id = ?',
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

    public function darBaja(string $inscripcionId, string $motivo): void
    {
        DB::transaction(function () use ($inscripcionId, $motivo): void {
            $inscripcion = DB::selectOne('SELECT id FROM inscripcion WHERE id = ? FOR UPDATE', [$inscripcionId]);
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
}
