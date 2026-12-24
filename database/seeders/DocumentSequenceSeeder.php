<?php

namespace Database\Seeders;

use App\Models\DocumentSequence;
use Illuminate\Database\Seeder;

class DocumentSequenceSeeder extends Seeder
{
    private array $sequences = [
        ['prefix' => 'EQ', 'next_number' => 1],
        ['prefix' => 'OS', 'next_number' => 1],
        ['prefix' => 'CAS', 'next_number' => 1],
        ['prefix' => 'PRE', 'next_number' => 1],
        ['prefix' => 'LAB', 'next_number' => 1],
        ['prefix' => 'PAY', 'next_number' => 1],
        // Fase 10: numeración de mesa de ayuda, solicitudes, cambios y sedes.
        ['prefix' => 'TKT', 'next_number' => 1],
        ['prefix' => 'REQ', 'next_number' => 1],
        ['prefix' => 'CHG', 'next_number' => 1],
        ['prefix' => 'SIT', 'next_number' => 1],
    ];

    public function run(): void
    {
        foreach ($this->sequences as $sequence) {
            DocumentSequence::firstOrCreate(
                ['prefix' => $sequence['prefix']],
                $sequence
            );
        }
    }
}
