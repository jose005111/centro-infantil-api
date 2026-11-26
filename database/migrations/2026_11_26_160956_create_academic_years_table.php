<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('academic_years', function (Blueprint $table) {
            $table->id();
            $table->string('nome')->unique();
            $table->date('data_inicio');
            $table->date('data_fim');
            $table->boolean('activo')->default(false)->index();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE academic_years ADD COLUMN activa_chave TINYINT(1) GENERATED ALWAYS AS (IF(activo = 1, 1, NULL)) STORED');
        DB::statement('ALTER TABLE academic_years ADD UNIQUE INDEX academic_years_activa_chave_unique (activa_chave)');
    }

    public function down(): void
    {
        Schema::dropIfExists('academic_years');
    }
};
