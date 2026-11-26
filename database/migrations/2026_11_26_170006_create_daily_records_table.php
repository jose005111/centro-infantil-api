<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_records', function (Blueprint $table) {
            $table->id();
            $table->foreignId('enrollment_id')->constrained('enrollments')->restrictOnDelete();
            $table->date('data');
            $table->string('presenca');
            $table->text('participacao')->nullable();
            $table->text('comportamento')->nullable();
            $table->text('alimentacao')->nullable();
            $table->text('descanso')->nullable();
            $table->text('actividades')->nullable();
            $table->text('observacoes')->nullable();
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['enrollment_id', 'data']);
            $table->index(['data', 'presenca']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_records');
    }
};
