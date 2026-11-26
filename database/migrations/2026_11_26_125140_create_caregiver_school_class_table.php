<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('caregiver_school_class', function (Blueprint $table) {
            $table->id();
            $table->foreignId('caregiver_id')->constrained('caregivers')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->boolean('e_responsavel')->default(false);
            $table->date('data_inicio');
            $table->date('data_fim')->nullable();
            $table->timestamps();

            $table->unique(['caregiver_id', 'school_class_id', 'data_inicio'], 'caregiver_school_class_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('caregiver_school_class');
    }
};
