<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_type_id')->constrained('fee_types')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('grade_level_id')->nullable()->constrained('grade_levels')->restrictOnDelete();
            $table->decimal('valor', 12, 2);
            $table->timestamps();
        });

        DB::statement('ALTER TABLE fee_prices ADD COLUMN classe_chave BIGINT UNSIGNED GENERATED ALWAYS AS (COALESCE(grade_level_id, 0)) STORED');
        DB::statement('ALTER TABLE fee_prices ADD UNIQUE INDEX fee_prices_fee_type_id_academic_year_id_classe_chave_unique (fee_type_id, academic_year_id, classe_chave)');
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_prices');
    }
};
