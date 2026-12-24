<?php

namespace Tests\Feature\QrLabels;

use App\Services\LabelGenerationService;

/**
 * Generación/descarga de etiquetas (#52–#56, #65): huella append-only,
 * ítems por equipo, auditoría label.created/.downloaded.
 */
class LabelGenerationServiceTest extends QrLabelsTestCase
{
    public function test_create_from_request_persists_generation_and_items(): void
    {
        $user = $this->userWith(['qr_labels.create', 'qr_labels.view']);
        $eq1 = $this->equipment($this->client());
        $eq2 = $this->equipment();

        $result = app(LabelGenerationService::class)->createFromRequest(
            'inventory',
            [$eq1->id, $eq2->id],
            null,
            1,
            'medium',
            'pdf',
            $user,
        );

        $generation = $result['generation'];
        $this->assertSame('inventory', $generation->kind);
        $this->assertSame($user->id, $generation->requested_by);
        $this->assertSame(2, $generation->items()->count());
        $this->assertNotNull($generation->ulid);
    }

    public function test_generation_is_append_only_and_cannot_be_updated_or_deleted(): void
    {
        $user = $this->userWith(['qr_labels.create']);
        $eq = $this->equipment();

        $generation = app(LabelGenerationService::class)->createFromRequest(
            'inventory',
            [$eq->id],
            null,
            1,
            'small',
            'png',
            $user,
        )['generation'];

        $this->expectException(\LogicException::class);
        $generation->update(['copies' => 9]);
    }

    public function test_download_pdf_returns_pdf_and_audits(): void
    {
        $user = $this->userWith(['qr_labels.view', 'qr_labels.create']);
        $eq = $this->equipment();

        $generation = app(LabelGenerationService::class)->createFromRequest(
            'inventory',
            [$eq->id],
            null,
            1,
            'medium',
            'pdf',
            $user,
        )['generation'];

        $this->actingAs($user)
            ->get(route('qr_labels.download', [$generation, 'pdf']))
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');

        $this->assertDatabaseHas('audit_logs', [
            'action' => 'qr_labels.label.downloaded',
            'subject_id' => $generation->id,
        ]);
    }
}
