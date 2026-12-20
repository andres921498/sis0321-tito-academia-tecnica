<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        DB::table('baja')->delete();
        DB::table('inscripcion')->delete();
        DB::table('estudiante')->delete();
        DB::table('curso')->delete();

        $estudiantes = [];
        for ($i = 1; $i <= 10; $i++) {
            $estudiantes[$i] = sprintf('11111111-1111-1111-1111-%012d', $i);
            DB::table('estudiante')->insert([
                'id' => $estudiantes[$i],
                'cedula' => sprintf('%07d', 1000000 + $i),
                'nombre' => "Estudiante {$i}",
                'email' => "est{$i}@academia.edu",
                'created_at' => now(),
            ]);
        }

        DB::table('curso')->insert([
            ['id' => 'a1111111-1111-1111-1111-111111111111', 'nombre' => 'Curso A - Excel Avanzado', 'capacidad' => 20, 'minimo_apertura' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 'b2222222-2222-2222-2222-222222222222', 'nombre' => 'Curso B - Power BI', 'capacidad' => 10, 'minimo_apertura' => 10, 'created_at' => now(), 'updated_at' => now()],
            ['id' => 'c3333333-3333-3333-3333-333333333333', 'nombre' => 'Curso C - Python Básico', 'capacidad' => 15, 'minimo_apertura' => null, 'created_at' => now(), 'updated_at' => now()],
        ]);

        $inscripciones = [];
        foreach (['A' => 7, 'B' => 10, 'C' => 4] as $curso => $cantidad) {
            $cursoId = match ($curso) {
                'A' => 'a1111111-1111-1111-1111-111111111111',
                'B' => 'b2222222-2222-2222-2222-222222222222',
                'C' => 'c3333333-3333-3333-3333-333333333333',
            };
            for ($i = 1; $i <= $cantidad; $i++) {
                $prefix = match ($curso) {
                    'A' => 'aaaa1111',
                    'B' => 'bbbb2222',
                    'C' => 'cccc3333',
                };
                $inscripciones[] = [
                    'id' => sprintf('%s-1111-1111-1111-%012d', $prefix, $i),
                    'curso_id' => $cursoId,
                    'estudiante_id' => $estudiantes[$i],
                    'fecha_inscripcion' => now(),
                ];
            }
        }
        DB::table('inscripcion')->insert($inscripciones);

        $this->command?->info('Dataset dorado cargado: 1 alerta, brecha total 3.');
    }
}
