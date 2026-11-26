<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcements', function (Blueprint $table) {
            $table->id();
            $table->string('titulo');
            $table->text('conteudo');
            $table->boolean('para_todos')->default(false);
            $table->timestamp('publicado_em')->nullable();
            $table->timestamp('expira_em')->nullable();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['publicado_em', 'expira_em']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcements');
    }
};
