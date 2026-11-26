<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('development_assessments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->foreignId('development_area_id')->constrained('development_areas')->restrictOnDelete();
            $table->string('periodo');
            $table->date('data_avaliacao');
            $table->string('nivel');
            $table->text('observacao')->nullable();
            $table->boolean('visivel_encarregado')->default(false);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['enrollment_id', 'development_area_id', 'periodo'], 'development_assessment_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('development_assessments');
    }
};
