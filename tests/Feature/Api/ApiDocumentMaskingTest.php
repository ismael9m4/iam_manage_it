<?php

namespace Tests\Feature\Api;

use App\Models\Affiliation;
use App\Models\Client;
use App\Models\Plan;
use App\Services\AffiliationService;

/**
 * F9-C, D09: la API NUNCA expone documentos completos; salen enmascarados.
 */
class ApiDocumentMaskingTest extends ApiTestCase
{
    public function test_client_by_ulid_masks_documents(): void
    {
        $this->enableModules(['clients']);
        $user = $this->userWith(['clients.view']);
        $this->actingAsApiUser($user);

        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => '30711111114']);

        $response = $this->getJson('/api/v1/clients/'.$client->ulid)
            ->assertOk()
            ->assertJsonPath('data.dni', '20*****6')
            ->assertJsonPath('data.cuit', '30********4');

        $content = $response->getContent();
        $this->assertStringNotContainsString('20123456', $content);
        $this->assertStringNotContainsString('30711111114', $content);
    }

    public function test_affiliation_by_ulid_masks_affiliation_number(): void
    {
        $this->enableModules(['clients', 'affiliations']);
        $user = $this->userWith(['clients.view', 'affiliations.view']);
        $this->actingAsApiUser($user);

        $client = Client::factory()->create(['dni' => '20123456', 'cuit' => null]);
        $plan = Plan::factory()->create(['monthly_price' => 12000]);
        $affiliation = app(AffiliationService::class)->create($client, $plan, [
            'start_date' => now()->toDateString(),
            'billing_frequency' => 'monthly',
            'charging_mode' => 'advance',
            'billing_day' => 5,
            'document_type' => 'dni',
        ]);

        $response = $this->getJson('/api/v1/affiliations/'.$affiliation->ulid)
            ->assertOk()
            ->assertJsonPath('data.document_type', 'dni')
            ->assertJsonPath('data.affiliation_number', '20*****6');

        $content = $response->getContent();
        $this->assertStringNotContainsString('20123456', $content);

        $this->assertNotNull(Affiliation::find($affiliation->id));
    }
}
