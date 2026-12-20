<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // timestamp(0) redondea CURRENT_TIMESTAMP hacia arriba y puede violar
        // los CHECK (fecha <= now()). Con microsegundos no hay desfase.
        DB::statement('ALTER TABLE inscripcion ALTER COLUMN fecha_inscripcion TYPE timestamp(6)');
        DB::statement('ALTER TABLE baja ALTER COLUMN fecha_baja TYPE timestamp(6)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE inscripcion ALTER COLUMN fecha_inscripcion TYPE timestamp(0)');
        DB::statement('ALTER TABLE baja ALTER COLUMN fecha_baja TYPE timestamp(0)');
    }
};
