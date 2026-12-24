<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('financial_state_histories', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->string('from_status')->nullable(); // al_day|pending|partial|overdue|delinquent|in_favor
            $table->string('to_status');
            $table->text('reason')->nullable();
            $table->foreignId('actor_user')->nullable()->constrained('users')->nullOnDelete(); // NULL = sistema
            $table->timestamp('created_at')->useCurrent();
        });

        Schema::table('financial_state_histories', function (Blueprint $table) {
            $table->index(['client_id', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('financial_state_histories');
    }
};
