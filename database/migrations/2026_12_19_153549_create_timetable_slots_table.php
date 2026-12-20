<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
       Schema::create('timetable_slots', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
    $table->foreignUuid('class_id')->constrained('classes')->cascadeOnDelete();
    $table->foreignUuid('subject_id')->constrained('subjects')->restrictOnDelete();
    $table->foreignId('teacher_user_id')->constrained('users')->restrictOnDelete();
    $table->foreignUuid('room_id')->nullable()->constrained('rooms')->nullOnDelete();
    $table->foreignUuid('time_slot_id')->constrained('time_slots')->cascadeOnDelete();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('timetable_slots');
    }
};
