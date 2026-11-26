<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('guardian_id')->nullable()->constrained('guardians')->restrictOnDelete();
            $table->date('data_pagamento');
            $table->decimal('valor', 12, 2);
            $table->string('metodo')->index();
            $table->string('referencia')->nullable();
            $table->string('comprovativo_caminho')->nullable();
            $table->string('estado')->default('confirmado')->index();
            $table->foreignId('received_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('anulado_em')->nullable();
            $table->text('motivo_anulacao')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments');
    }
};
