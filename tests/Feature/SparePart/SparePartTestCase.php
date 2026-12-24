<?php

namespace Tests\Feature\SparePart;

use Tests\Feature\Budget\BudgetTestCase;

/**
 * Base para spares/suppliers: reutiliza el andamiaje de Budget (módulos, usuarios,
 * secuencias PRE/OS) ya que spare_parts se habilita junto a budgets en Fase 6.
 */
abstract class SparePartTestCase extends BudgetTestCase
{
    protected function sparePartPayload(array $data = []): array
    {
        return array_merge([
            'code' => 'REP-TEST-01',
            'name' => 'Repuesto de prueba',
            'category' => 'Electrónica',
            'compatible_brand' => 'Genérico',
            'cost' => 5000,
            'price' => 7500,
            'stock' => 4,
            'min_stock' => 1,
            'active' => true,
        ], $data);
    }

    protected function supplierPayload(array $data = []): array
    {
        return array_merge([
            'name' => 'Proveedor Test S.A.',
            'tax_id' => '30-99999999-9',
            'contact' => 'Compras',
            'phone' => '+54 11 5555-0199',
            'email' => 'compras@proveedortest.example',
            'notes' => 'Proveedor de test',
        ], $data);
    }
}
