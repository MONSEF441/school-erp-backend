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
        Schema::create('grades', function (Blueprint $table) {
    $table->uuid('id')->primary();
    $table->foreignUuid('tenant_id')->constrained('tenants')->cascadeOnDelete();
    $table->foreignUuid('student_id')->constrained('students')->cascadeOnDelete();
    $table->foreignUuid('subject_id')->constrained('subjects')->restrictOnDelete();
    $table->foreignUuid('term_id')->constrained('terms')->cascadeOnDelete();
    $table->decimal('score', 5, 2);
    $table->decimal('max_score', 5, 2)->default(20.00);
    $table->foreignId('graded_by_user_id')->nullable()->constrained('users')->nullOnDelete();
    $table->timestamps();
});
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('grades');
    }
};
