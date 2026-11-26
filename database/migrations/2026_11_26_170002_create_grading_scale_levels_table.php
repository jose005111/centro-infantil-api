<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('grading_scale_levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grading_scale_id')->constrained('grading_scales')->restrictOnDelete();
            $table->string('designacao');
            $table->text('descricao')->nullable();
            $table->integer('valor_minimo');
            $table->integer('valor_maximo');
            $table->timestamps();

            $table->unique(['grading_scale_id', 'designacao']);
            $table->unique(['id', 'grading_scale_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('grading_scale_levels');
    }
};
