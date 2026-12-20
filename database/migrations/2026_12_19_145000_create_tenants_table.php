<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('subdomain')->unique();
            $table->string('name');
            $table->string('logo_url')->nullable();
            $table->string('locale', 10)->default('fr');
            $table->string('status', 32)->default('active'); // active, suspended, archived
            $table->unsignedInteger('retention_days')->default(365);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('tenants');
    }
};