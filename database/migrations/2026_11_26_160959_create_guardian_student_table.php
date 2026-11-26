<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('guardian_student', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->constrained('guardians')->cascadeOnDelete();
            $table->foreignId('student_id')->constrained('students')->cascadeOnDelete();
            $table->string('parentesco');
            $table->boolean('e_principal')->default(false);
            $table->boolean('e_responsavel_financeiro')->default(false);
            $table->boolean('pode_levantar_aluno')->default(false);
            $table->boolean('pode_consultar')->default(false);
            $table->timestamps();

            $table->unique(['guardian_id', 'student_id']);
        });

        DB::statement('ALTER TABLE guardian_student ADD COLUMN principal_chave BIGINT UNSIGNED GENERATED ALWAYS AS (IF(e_principal = 1, student_id, NULL)) STORED');
        DB::statement('ALTER TABLE guardian_student ADD COLUMN financeiro_chave BIGINT UNSIGNED GENERATED ALWAYS AS (IF(e_responsavel_financeiro = 1, student_id, NULL)) STORED');
        DB::statement('ALTER TABLE guardian_student ADD UNIQUE INDEX guardian_student_principal_chave_unique (principal_chave)');
        DB::statement('ALTER TABLE guardian_student ADD UNIQUE INDEX guardian_student_financeiro_chave_unique (financeiro_chave)');
    }

    public function down(): void
    {
        Schema::dropIfExists('guardian_student');
    }
};
