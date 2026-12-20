<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('curso', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nombre', 150)->unique();
            $table->integer('capacidad');
            $table->integer('minimo_apertura')->nullable();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE curso ADD CONSTRAINT curso_capacidad_check CHECK (capacidad > 0)');
        DB::statement('ALTER TABLE curso ADD CONSTRAINT curso_minimo_check CHECK (minimo_apertura IS NULL OR (minimo_apertura >= 0 AND minimo_apertura <= capacidad))');

        Schema::create('estudiante', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('nombre', 150);
            $table->string('email', 150)->unique();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('inscripcion', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('curso_id');
            $table->uuid('estudiante_id');
            $table->timestamp('fecha_inscripcion', 6)->useCurrent();
            $table->index('curso_id');
            $table->index('estudiante_id');

            $table->foreign('curso_id')->references('id')->on('curso')->restrictOnDelete();
            $table->foreign('estudiante_id')->references('id')->on('estudiante')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE inscripcion ADD CONSTRAINT inscripcion_fecha_check CHECK (fecha_inscripcion <= now())');

        Schema::create('baja', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->uuid('inscripcion_id')->unique();
            $table->timestamp('fecha_baja', 6)->useCurrent();
            $table->string('motivo', 200);
            $table->index('inscripcion_id');

            $table->foreign('inscripcion_id')->references('id')->on('inscripcion')->restrictOnDelete();
        });

        DB::statement('ALTER TABLE baja ADD CONSTRAINT baja_fecha_check CHECK (fecha_baja <= now())');

        DB::statement(<<<'SQL'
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
            GROUP BY c.id, c.nombre, c.capacidad, c.minimo_apertura
        SQL);

        DB::statement(<<<'SQL'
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
            ORDER BY brecha DESC, nombre ASC
        SQL);

        DB::statement(<<<'SQL'
            CREATE OR REPLACE VIEW v_resumen AS
            SELECT
                COUNT(*) FILTER (WHERE minimo_apertura IS NOT NULL AND ocupadas < minimo_apertura) AS cursos_en_alerta,
                COALESCE(SUM(minimo_apertura - ocupadas) FILTER (
                    WHERE minimo_apertura IS NOT NULL AND ocupadas < minimo_apertura
                ), 0) AS brecha_total_plazas,
                COUNT(*) AS total_cursos,
                SUM(ocupadas) AS total_ocupadas
            FROM v_ocupacion
        SQL);
    }

    public function down(): void
    {
        DB::statement('DROP VIEW IF EXISTS v_resumen');
        DB::statement('DROP VIEW IF EXISTS v_alertas');
        DB::statement('DROP VIEW IF EXISTS v_ocupacion');
        Schema::dropIfExists('baja');
        Schema::dropIfExists('inscripcion');
        Schema::dropIfExists('estudiante');
        Schema::dropIfExists('curso');
    }
};
