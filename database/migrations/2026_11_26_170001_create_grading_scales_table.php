<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_scales', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->string('nome');
            $table->integer('valor_minimo');
            $table->integer('valor_maximo');
            $table->boolean('activo')->default(true);
            $table->timestamps();

            $table->unique(['academic_year_id', 'nome']);
            $table->index(['academic_year_id', 'activo']);
        });

        DB::statement('ALTER TABLE grading_scales ADD COLUMN activa_chave BIGINT UNSIGNED GENERATED ALWAYS AS (IF(activo = 1, academic_year_id, NULL)) STORED');
        DB::statement('ALTER TABLE grading_scales ADD UNIQUE INDEX grading_scales_activa_chave_unique (activa_chave)');
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_scales');
    }
};
