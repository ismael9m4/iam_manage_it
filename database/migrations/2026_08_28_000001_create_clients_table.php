<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('clients', function (Blueprint $table) {
            $table->id();
            $table->char('ulid', 26)->nullable()->unique();
            $table->string('type')->default('person'); // person|company (D024)

            // Person
            $table->string('first_name')->nullable();
            $table->string('last_name')->nullable();
            $table->date('birthdate')->nullable();

            // Company
            $table->string('company_name')->nullable();
            $table->string('trade_name')->nullable();

            // Tax / identification
            $table->string('dni')->nullable();
            $table->string('cuit')->nullable();

            // Contact
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->string('mobile')->nullable();

            // Address (single in V1, D024)
            $table->string('address_street')->nullable();
            $table->string('address_city')->nullable();
            $table->string('address_province')->nullable();
            $table->string('address_postal_code')->nullable();
            $table->string('address_country', 2)->default('AR');

            // Contractual status separate from cached financial_status (D022)
            $table->string('status')->default('active'); // active|inactive|suspended
            $table->string('financial_status')->default('al_day'); // CACHE recalculable, nunca fuente de verdad

            $table->text('notes')->nullable();
            $table->timestamps();
            $table->softDeletes();
        });

        Schema::create('client_contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('role')->nullable();
            $table->string('email')->nullable();
            $table->string('phone')->nullable();
            $table->boolean('is_primary')->default(false);
            $table->timestamps();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->index('dni');
            $table->index('email');
            $table->index('cuit');
            $table->index('company_name');
            $table->index('type');
            $table->index('status');
        });

        Schema::table('client_contacts', function (Blueprint $table) {
            $table->index('email');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('client_contacts');
        Schema::dropIfExists('clients');
    }
};
