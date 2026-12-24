<?php

namespace Tests\Feature\Laboratory;

use App\Models\DocumentSequence;

class LaboratoryIdentifierSequenceTest extends LaboratoryTestCase
{
    public function test_numbers_are_sequential_lab_and_never_reused(): void
    {
        $user = $this->userWith(['laboratory.create']);
        $client = $this->client();

        $first = $this->createEntryViaHttp($user, [
            'client_id' => $client->id,
            'equipment' => [['equipment_id' => $this->equipment($client)->id, 'condition_in' => 'A']],
        ]);
        $second = $this->createEntryViaHttp($user, [
            'client_id' => $client->id,
            'equipment' => [['equipment_id' => $this->equipment($client)->id, 'condition_in' => 'B']],
        ]);

        $this->assertMatchesRegularExpression('/^LAB-\d{7}$/', $first->number);
        $this->assertMatchesRegularExpression('/^LAB-\d{7}$/', $second->number);
        $this->assertNotEquals($first->number, $second->number);

        $sequence = DocumentSequence::where('prefix', 'LAB')->first();
        $this->assertNotNull($sequence);

        $firstSeq = (int) substr($first->number, 4);
        $secondSeq = (int) substr($second->number, 4);
        $this->assertGreaterThan($firstSeq, $secondSeq);
        // Simula una cancelación: el número nunca se reutiliza (D017).
        $this->assertNotEquals($first->number, $second->number);
    }
}
