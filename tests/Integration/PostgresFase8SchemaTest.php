<?php

namespace Tests\Integration;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

/**
 * Esquema Fase 8 contra PostgreSQL real (phpunit.integration.xml):
 * índices de reportes/búsqueda (#31/#32/#35), tabla personal_access_tokens (Sanctum, D029)
 * e idempotency_key en refunds (D021, migración aditiva de Fase 8).
 */
class PostgresFase8SchemaTest extends TestCase
{
    use RefreshDatabase;

    public function test_fase8_reporting_indexes_exist(): void
    {
        foreach ([
            'idx_fm_due_date',
            'idx_fm_occurred_at',
            'idx_clients_financial_status',
            'idx_services_finished_at',
            'idx_equipment_owner_type',
            'idx_lab_entry_datetime',
        ] as $index) {
            $this->assertTrue(
                Schema::hasIndex('financial_movements', $index)
                    || Schema::hasIndex('clients', $index)
                    || Schema::hasIndex('services', $index)
                    || Schema::hasIndex('equipment', $index)
                    || Schema::hasIndex('laboratory_entries', $index),
                "Falta el índice {$index}"
            );
        }
    }

    public function test_personal_access_tokens_table_exists(): void
    {
        $this->assertTrue(Schema::hasTable('personal_access_tokens'));

        $columns = array_column(DB::select('SELECT column_name FROM information_schema.columns WHERE table_name = \'personal_access_tokens\''), 'column_name');
        foreach (['tokenable_type', 'tokenable_id', 'name', 'token', 'abilities', 'last_used_at'] as $column) {
            $this->assertContains($column, $columns);
        }
    }

    public function test_refunds_idempotency_key_column_exists_and_unique(): void
    {
        $this->assertTrue(Schema::hasColumn('refunds', 'idempotency_key'));

        $indexes = DB::select("SELECT indexname FROM pg_indexes WHERE tablename = 'refunds'");
        $this->assertCount(1, array_filter($indexes, fn ($row) => $row->indexname === 'refunds_idempotency_key_unique'));
    }
}
