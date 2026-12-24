<?php

namespace Database\Seeders;

use App\Models\Country;
use Illuminate\Database\Seeder;

/**
 * Catálogo de países (ISO 3166-1 alpha-2) para el dropdown del cliente (F9-B).
 * Idempotente (firstOrCreate por code). La clientela actual es AR/regional; el catálogo es
 * extensible vía seeder sin tocar la columna clients.address_country (referencia por código).
 */
class CountrySeeder extends Seeder
{
    private array $countries = [
        'AR' => 'Argentina',
        'BO' => 'Bolivia',
        'BR' => 'Brasil',
        'CL' => 'Chile',
        'CO' => 'Colombia',
        'EC' => 'Ecuador',
        'MX' => 'México',
        'PA' => 'Panamá',
        'PE' => 'Perú',
        'PY' => 'Paraguay',
        'UY' => 'Uruguay',
        'VE' => 'Venezuela',
        'US' => 'Estados Unidos',
        'ES' => 'España',
    ];

    public function run(): void
    {
        foreach ($this->countries as $code => $name) {
            Country::firstOrCreate(
                ['code' => $code],
                ['name' => $name, 'active' => true]
            );
        }
    }
}
