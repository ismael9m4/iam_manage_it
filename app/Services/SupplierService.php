<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Operaciones de dominio de Suppliers (módulo SpareParts, catálogo simple #28).
 */
class SupplierService
{
    public function create(array $data, ?User $user): Supplier
    {
        return DB::transaction(function () use ($data) {
            $supplier = Supplier::create($data);

            AuditLogger::log('spare_parts.supplier_create', 'spare_parts', $supplier, null,
                ['name' => $supplier->name], 'Alta de proveedor', request());

            return $supplier;
        });
    }

    public function update(Supplier $supplier, array $data, ?User $user): Supplier
    {
        return DB::transaction(function () use ($supplier, $data) {
            $old = $supplier->getAttributes();
            $supplier->fill($data);
            $supplier->save();

            AuditLogger::log('spare_parts.supplier_update', 'spare_parts', $supplier, $old,
                $supplier->getAttributes(), 'Modificación de proveedor', request());

            return $supplier;
        });
    }

    /**
     * Borrado de proveedor: bloqueado si repuestos del catálogo lo referencian
     * (conservar la trazabilidad del catálogo, #28).
     */
    public function delete(Supplier $supplier, ?User $user): void
    {
        DB::transaction(function () use ($supplier) {
            if ($supplier->spareParts()->exists()) {
                throw new \LogicException('El proveedor tiene repuestos asociados y no puede borrarse.');
            }

            $before = $supplier->getAttributes();
            $supplier->delete();

            AuditLogger::log('spare_parts.supplier_delete', 'spare_parts', $supplier, $before, null,
                'Baja de proveedor', request());
        });
    }
}
