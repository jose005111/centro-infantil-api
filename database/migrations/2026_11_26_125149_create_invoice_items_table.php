<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoice_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained('invoices')->restrictOnDelete();
            $table->foreignId('fee_type_id')->constrained('fee_types')->restrictOnDelete();
            $table->string('descricao');
            $table->date('mes_referencia')->nullable();
            $table->string('chave_cobranca')->nullable()->unique();
            $table->unsignedInteger('quantidade')->default(1);
            $table->decimal('valor_unitario', 12, 2);
            $table->decimal('desconto', 12, 2)->default(0);
            $table->decimal('multa', 12, 2)->default(0);
            $table->decimal('total', 12, 2);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoice_items');
    }
};
