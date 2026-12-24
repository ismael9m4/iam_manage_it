<?php

namespace Database\Seeders;

use App\Models\Organization;
use Illuminate\Database\Seeder;

class OrganizationSeeder extends Seeder
{
    public function run(): void
    {
        Organization::firstOrCreate(
            ['tax_id' => '20-00000000-0'],
            [
                'name' => 'IAM Manage IT',
                'trade_name' => 'IAM Manage IT',
                'address_street' => 'Dirección principal',
                'address_city' => 'Ciudad',
                'address_province' => 'Provincia',
                'address_postal_code' => '0000',
                'address_country' => 'AR',
                'email' => 'admin@iam-manage-it.local',
                'active' => true,
            ]
        );
    }
}
