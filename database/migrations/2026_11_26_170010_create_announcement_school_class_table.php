<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('announcement_school_class', function (Blueprint $table) {
            $table->id();
            $table->foreignId('announcement_id')->constrained('announcements')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['announcement_id', 'school_class_id'], 'announcement_school_class_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('announcement_school_class');
    }
};
