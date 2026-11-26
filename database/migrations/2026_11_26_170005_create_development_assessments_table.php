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
            $table->foreignId('evaluation_period_id')->constrained('evaluation_periods')->restrictOnDelete();
            $table->foreignId('grading_scale_id')->constrained('grading_scales')->restrictOnDelete();
            $table->unsignedBigInteger('grading_scale_level_id');
            $table->integer('valor');
            $table->date('data_avaliacao');
            $table->text('observacao')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['enrollment_id', 'development_area_id', 'evaluation_period_id'], 'dev_assessments_enrollment_area_period_unique');
            $table->index(['grading_scale_level_id', 'grading_scale_id'], 'dev_assessments_level_scale_index');
            $table->index('data_avaliacao');
            $table->foreign(['grading_scale_level_id', 'grading_scale_id'], 'development_assessments_level_scale_foreign')
                ->references(['id', 'grading_scale_id'])
                ->on('grading_scale_levels')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('development_assessments');
    }
};
