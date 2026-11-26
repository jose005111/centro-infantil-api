<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('school_classes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->foreignId('grade_level_id')->constrained('grade_levels')->restrictOnDelete();
            $table->string('nome');
            $table->unsignedTinyInteger('idade_minima')->nullable();
            $table->unsignedTinyInteger('idade_maxima')->nullable();
            $table->string('turno');
            $table->string('sala')->nullable();
            $table->unsignedInteger('capacidade');
            $table->timestamps();

            $table->unique(['academic_year_id', 'nome']);
            $table->unique(['id', 'academic_year_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('school_classes');
    }
};
