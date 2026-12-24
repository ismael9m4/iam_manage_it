<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fase 10: identidades de Google Chat y deduplicación de mensajes (D083).
 * NUNCA se almacena el token del bot ni el payload crudo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('chat_identities', function (Blueprint $table) {
            $table->id();
            $table->string('provider')->default('google_chat');
            $table->string('external_user_id');
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('client_id')->nullable()->constrained('clients')->nullOnDelete();
            $table->string('display_name')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->unique(['provider', 'external_user_id']);
            $table->index('user_id');
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->string('google_message_id')->unique();
            $table->string('provider')->default('google_chat');
            $table->string('external_user_id')->nullable();
            $table->string('command')->nullable();
            $table->text('response')->nullable();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('ticket_id')->nullable()->constrained('tickets')->nullOnDelete();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('chat_identities');
    }
};
