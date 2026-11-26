<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('late_fee_rules', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('grade_level_id')->nullable()->constrained('grade_levels')->restrictOnDelete();
            $table->string('tipo');
            $table->decimal('valor', 12, 2);
            $table->unsignedInteger('dias_tolerancia')->default(0);
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE late_fee_rules ADD COLUMN classe_chave BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(grade_level_id, 0)) STORED');
        DB::statement('ALTER TABLE late_fee_rules ADD UNIQUE INDEX late_fee_rules_academic_year_id_classe_chave_unique (academic_year_id, classe_chave)');
    }

    public function down(): void
    {
        Schema::dropIfExists('late_fee_rules');
    }
};
