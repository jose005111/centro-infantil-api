<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_events', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->text('descricao')->nullable();
            $table->dateTime('inicio_em');
            $table->dateTime('fim_em')->nullable();
            $table->string('local')->nullable();
            $table->boolean('para_todos')->default(false);
            $table->timestamp('publicado_em')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publicado_em', 'inicio_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_events');
    }
};
