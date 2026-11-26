<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table) {
            $table->id();
            $table->string('numero')->unique();
            $table->foreignId('student_id')->constrained('students')->restrictOnDelete();
            $table->unsignedBigInteger('enrollment_id')->nullable();
            $table->foreignId('guardian_id')->constrained('guardians')->restrictOnDelete();
            $table->date('data_emissao');
            $table->date('data_vencimento');
            $table->decimal('total', 12, 2);
            $table->string('estado');
            $table->foreignId('issued_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('cancelled_by')->nullable()->constrained('users')->restrictOnDelete();
            $table->timestamp('anulada_em')->nullable();
            $table->text('motivo_anulacao')->nullable();
            $table->timestamps();

            $table->index(['enrollment_id', 'student_id']);

            $table->foreign(['enrollment_id', 'student_id'])
                ->references(['id', 'student_id'])
                ->on('enrollments')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
