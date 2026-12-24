<?php

namespace Tests\Feature\QrLabels;

use App\Models\LabelTemplate;

/**
 * RBAC de Fase 7 (SECURITY.md): accesos por permiso granular, nunca por ocultamiento.
 * qr_labels.view/create/update y guarantees.view/create/annul.
 */
class QrLabelsRbacTest extends QrLabelsTestCase
{
    public function test_generate_label_requires_qr_labels_create(): void
    {
        $eq = $this->equipment($this->client());
        $user = $this->userWith(['qr_labels.view']);

        $this->actingAs($user)
            ->post(route('qr_labels.store'), [
                'kind' => 'inventory',
                'equipment_ids' => [$eq->id],
                'copies' => 1,
                'size_preset' => 'medium',
                'output_format' => 'pdf',
            ])
            ->assertForbidden();
    }

    public function test_index_label_requires_qr_labels_view(): void
    {
        $user = $this->userWith([]);
        $this->actingAs($user)->get(route('qr_labels.index'))->assertForbidden();
    }

    public function test_create_label_page_allows_qr_labels_create(): void
    {
        $user = $this->userWith(['qr_labels.view', 'qr_labels.create']);
        $this->actingAs($user)->get(route('qr_labels.create'))->assertOk();
    }

    public function test_template_update_requires_qr_labels_update(): void
    {
        $template = LabelTemplate::factory()->create(['kind' => 'inventory']);
        $user = $this->userWith(['qr_labels.view', 'qr_labels.create']);

        $this->actingAs($user)
            ->put(route('qr_labels.templates.update', $template), [
                'name' => 'Nuevo',
                'kind' => 'inventory',
            ])
            ->assertForbidden();
    }

    public function test_guarantee_index_requires_guarantees_view(): void
    {
        $user = $this->userWith(['qr_labels.view']);
        $this->actingAs($user)->get(route('guarantees.index'))->assertForbidden();
    }

    public function test_guarantee_annul_requires_guarantees_annul(): void
    {
        $service = $this->finishedService();
        $guarantee = $this->guarantee($service);
        $user = $this->userWith(['guarantees.view', 'guarantees.create']);

        $this->actingAs($user)
            ->post(route('guarantees.annul', $guarantee), ['reason' => 'Motivo válido de anulación'])
            ->assertForbidden();
    }

    public function test_guarantee_annul_allowed_with_permission(): void
    {
        $service = $this->finishedService();
        $guarantee = $this->guarantee($service);
        $user = $this->userWith(['guarantees.view', 'guarantees.annul']);

        $this->actingAs($user)
            ->post(route('guarantees.annul', $guarantee), ['reason' => 'Motivo válido de anulación'])
            ->assertRedirect();

        $this->assertSame('annulled', $guarantee->refresh()->status);
    }
}
