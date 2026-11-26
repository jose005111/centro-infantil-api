<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollment_class_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id');
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id');
            $table->date('data_inicio');
            $table->date('data_fim')->nullable();
            $table->text('motivo')->nullable();
            $table->foreignId('changed_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->index(['enrollment_id', 'academic_year_id'], 'history_enrollment_year_index');
            $table->index(['school_class_id', 'academic_year_id'], 'history_class_year_index');
            $table->foreign(['enrollment_id', 'academic_year_id'], 'history_enrollment_year_foreign')
                ->references(['id', 'academic_year_id'])
                ->on('enrollments')
                ->restrictOnDelete();
            $table->foreign(['school_class_id', 'academic_year_id'], 'history_class_year_foreign')
                ->references(['id', 'academic_year_id'])
                ->on('school_classes')
                ->restrictOnDelete();
        });

        DB::statement('ALTER TABLE enrollment_class_histories ADD COLUMN aberta_chave BIGINT UNSIGNED GENERATED ALWAYS AS (IF(data_fim IS NULL, enrollment_id, NULL)) STORED');
        DB::statement('ALTER TABLE enrollment_class_histories ADD UNIQUE INDEX enrollment_class_histories_aberta_chave_unique (aberta_chave)');
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollment_class_histories');
    }
};
