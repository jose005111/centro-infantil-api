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
            $table->string('participacao')->nullable();
            $table->string('comportamento')->nullable();
            $table->string('alimentacao')->nullable();
            $table->string('descanso')->nullable();
            $table->text('actividades')->nullable();
            $table->text('observacoes')->nullable();
            $table->boolean('visivel_encarregado')->default(false);
            $table->foreignId('recorded_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['enrollment_id', 'data']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_records');
    }
};
