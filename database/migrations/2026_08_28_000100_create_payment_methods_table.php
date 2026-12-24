<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payment_methods', function (Blueprint $table) {
            $table->id();
            $table->string('name')->unique();
            $table->boolean('active')->default(true);
            // D025: esquema declarativo de campos extra por método (JSONB en PostgreSQL).
            $table->json('extra_fields_schema')->nullable();
            $table->timestamps();
        });

        Schema::table('payment_methods', function (Blueprint $table) {
            $table->index('active');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payment_methods');
    }
};
