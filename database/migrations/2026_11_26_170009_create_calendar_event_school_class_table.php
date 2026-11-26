<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('calendar_event_school_class', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendar_event_id')->constrained('calendar_events')->restrictOnDelete();
            $table->foreignId('school_class_id')->constrained('school_classes')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['calendar_event_id', 'school_class_id'], 'calendar_event_school_class_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('calendar_event_school_class');
    }
};
