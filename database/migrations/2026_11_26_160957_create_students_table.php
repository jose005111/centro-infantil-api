<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('students', function (Blueprint $table) {
            $table->id();
            $table->string('numero_processo')->unique();
            $table->string('nome_completo');
            $table->date('data_nascimento');
            $table->string('genero');
            $table->string('naturalidade')->nullable();
            $table->string('nacionalidade')->nullable();
            $table->string('numero_documento')->nullable()->unique();
            $table->string('morada')->nullable();
            $table->string('foto_caminho')->nullable();
            $table->string('grupo_sanguineo')->nullable();
            $table->text('alergias')->nullable();
            $table->text('observacoes_saude')->nullable();
            $table->string('contacto_emergencia_nome');
            $table->string('contacto_emergencia_telefone');
            $table->softDeletes();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('students');
    }
};
