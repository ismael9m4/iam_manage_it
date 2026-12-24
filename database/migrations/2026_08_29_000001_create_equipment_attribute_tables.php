<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('equipment_attribute_definitions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('equipment_type_id')->constrained()->cascadeOnDelete();
            $table->string('key');
            $table->string('label');
            // string|text|integer|decimal|date|boolean|enum (DATABASE.md)
            $table->string('data_type');
            $table->string('unit')->nullable();
            $table->boolean('required')->default(false);
            $table->unsignedInteger('sort_order')->default(0);
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['equipment_type_id', 'key']);
        });

        Schema::create('equipment_attribute_options', function (Blueprint $table) {
            $table->id();
            $table->foreignId('definition_id')->constrained('equipment_attribute_definitions')->cascadeOnDelete();
            $table->string('value');
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();

            $table->unique(['definition_id', 'value']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('equipment_attribute_options');
        Schema::dropIfExists('equipment_attribute_definitions');
    }
};
