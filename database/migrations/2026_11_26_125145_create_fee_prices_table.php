<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('fee_prices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('fee_type_id')->constrained('fee_types')->restrictOnDelete();
            $table->foreignId('academic_year_id')->constrained('academic_years')->restrictOnDelete();
            $table->unsignedBigInteger('school_class_id')->nullable();
            $table->decimal('valor', 12, 2);
            $table->unsignedBigInteger('turma_chave')->storedAs('COALESCE(`school_class_id`, 0)');
            $table->timestamps();

            $table->unique(['fee_type_id', 'academic_year_id', 'turma_chave']);
            $table->index(['school_class_id', 'academic_year_id']);

            $table->foreign(['school_class_id', 'academic_year_id'])
                ->references(['id', 'academic_year_id'])
                ->on('school_classes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fee_prices');
    }
};
