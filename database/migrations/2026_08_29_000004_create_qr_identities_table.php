<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('qr_identities', function (Blueprint $table) {
            $table->id();
            // 1—1 con el equipo (D007); la identidad del equipo nunca cambia.
            $table->foreignId('equipment_id')->unique()->constrained()->cascadeOnDelete();
            // Token opaco base64url (D017), 32 bytes → CHAR(43). Nunca código interno/DNI/secretos.
            $table->string('public_token', 43)->unique();
            $table->string('url_path');
            $table->string('previous_token', 43)->nullable();
            $table->timestamp('rotated_at')->nullable();
            $table->timestamp('revoked_at')->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index('public_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('qr_identities');
    }
};
