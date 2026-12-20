<?php

use Illuminate\Database\Migrations\Migration;

return new class extends Migration
{
    public function up(): void
    {
        // Intentionally kept as bigint to match users.id.
    }

    public function down(): void
    {
        // No-op.
    }
};