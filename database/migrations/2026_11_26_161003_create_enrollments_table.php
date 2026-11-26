<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('enrollments', function (Blueprint $table) {
            $table->id();
            $table->string('numero_matricula')->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('school_class_id')->nullable();
            $table->string('tipo');
            $table->string('estado');
            $table->date('data_matricula');
            $table->text('observacoes')->nullable();
            $table->foreignId('registered_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['student_id', 'academic_year_id']);
            $table->unique(['id', 'student_id']);
            $table->unique(['id', 'academic_year_id']);
            $table->index(['school_class_id', 'academic_year_id']);
            $table->foreign(['school_class_id', 'academic_year_id'])
                ->references(['id', 'academic_year_id'])
                ->on('school_classes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('enrollments');
    }
};
