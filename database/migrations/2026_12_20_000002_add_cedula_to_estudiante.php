<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('estudiante', 'cedula')) {
            Schema::table('estudiante', function (Blueprint $table): void {
                $table->string('cedula', 20)->nullable()->after('id');
            });
        }

        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS estudiante_cedula_unique ON estudiante (cedula)');

        DB::table('estudiante')->orderBy('id')->get()->each(function (object $estudiante, int $index): void {
            if (empty($estudiante->cedula)) {
                DB::table('estudiante')->where('id', $estudiante->id)->update([
                    'cedula' => sprintf('%07d', 1000001 + $index),
                ]);
            }
        });

        DB::statement('ALTER TABLE estudiante ALTER COLUMN cedula SET NOT NULL');
    }

    public function down(): void
    {
        Schema::table('estudiante', function (Blueprint $table): void {
            $table->dropColumn('cedula');
        });
    }
};
