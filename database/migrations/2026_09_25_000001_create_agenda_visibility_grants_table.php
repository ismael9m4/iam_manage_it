<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F9-E: delegación de visibilidad de agenda (PHASE-9-DESIGN-REVIEW §9).
     * Un grantor (dueño de agenda) otorga a un grantee visibilidad sobre SU agenda
     * (turnos donde es especialista vigente por D019 o que creó él mismo). Sin este registro,
     * un usuario con appointments.view NO ve agendas ajenas (anti-IDOR). created_by audita quién otorgó.
     */
    public function up(): void
    {
        Schema::create('agenda_visibility_grants', function (Blueprint $table) {
            $table->id();
            $table->foreignId('grantor_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('grantee_user_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->timestamps();

            $table->unique(['grantor_user_id', 'grantee_user_id']);
            $table->index('grantee_user_id');
        });

        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE agenda_visibility_grants ADD CONSTRAINT agenda_visibility_grants_not_self_check CHECK (grantor_user_id <> grantee_user_id)');
        }
    }

    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'pgsql') {
            DB::statement('ALTER TABLE agenda_visibility_grants DROP CONSTRAINT IF EXISTS agenda_visibility_grants_not_self_check');
        }

        Schema::dropIfExists('agenda_visibility_grants');
    }
};
