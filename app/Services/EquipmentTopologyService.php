<?php

namespace App\Services;

use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

/**
 * F9-F: jerarquía de red sobre Equipment (PHASE-9-DESIGN-REVIEW §10, opción A).
 * parent_id self-FK nullable (router -> switch -> AP).
 *
 * Autorización: pasa por EquipmentPolicy (equipment.update), igual que el resto de
 * acciones de dominio. La validación anti-ciclo es SIEMPRE a nivel de servicio (nunca
 * solo en la UI) y el cambio se audita con equipment.parent_changed.
 */
class EquipmentTopologyService
{
    /**
     * Profundidad máxima del árbol renderizado (salvaguarda ante datos corruptos).
     */
    public const MAX_DEPTH = 50;

    /**
     * Vincula un equipo a un padre (o lo desvincula si $parent es null). AUDIT.
     */
    public function setParent(Equipment $equipment, ?Equipment $parent, ?User $actor = null, ?string $reason = null): Equipment
    {
        return DB::transaction(function () use ($equipment, $parent, $reason) {
            $this->validate($equipment, $parent);

            $before = $equipment->parent_id;
            $after = $parent?->id;

            $equipment->parent_id = $after;
            $equipment->save();

            AuditLogger::log(
                'equipment.parent_changed', 'equipment', $equipment,
                ['parent_id' => $before], ['parent_id' => $after],
                $reason ?: 'Cambio de vínculo de red (F9-F)', request(),
            );

            return $equipment->fresh();
        });
    }

    /**
     * Desvincula un equipo de su padre (queda raíz). AUDIT.
     */
    public function removeParent(Equipment $equipment, ?User $actor = null, ?string $reason = null): Equipment
    {
        return $this->setParent($equipment, null, $actor, $reason ?: 'Equipo desconectado de su padre (F9-F)');
    }

    /**
     * Alias semántico de setParent: mueve un subárbol bajo un nuevo padre.
     */
    public function move(Equipment $equipment, ?Equipment $parent, ?User $actor = null, ?string $reason = null): Equipment
    {
        return $this->setParent($equipment, $parent, $actor, $reason);
    }

    /**
     * Validación anti-ciclo y de integridad del vínculo, independiente de la UI:
     * - un equipo retirado/eliminado no puede ser nodo de red;
     * - el padre no puede ser él mismo ni ninguna de sus RAÍCES de red (ciclo directo o indirecto).
     *
     * @throws \LogicException
     */
    public function validate(Equipment $equipment, ?Equipment $parent): void
    {
        if ($equipment->trashed() || $equipment->isTerminal()) {
            throw new \LogicException('Un equipo retirado o eliminado no puede integrar la red.');
        }

        if ($parent === null) {
            return;
        }

        if ($parent->trashed()) {
            throw new \LogicException('No se puede vincular un equipo como padre de otro.');
        }

        if ($parent->id === $equipment->id) {
            throw new \LogicException('Un equipo no puede ser padre de sí mismo.');
        }

        // Anti-ciclo indirecto: subir por la cadena de padres del candidato y
        // verificar que no se alcanza el propio equipo (A -> B -> C -> A).
        $cursor = $parent;
        $guard = 0;
        while ($cursor !== null && $guard < static::MAX_DEPTH) {
            $guard++;

            if ($cursor->id === $equipment->id) {
                throw new \LogicException('Ese vínculo crearía un ciclo en la red.');
            }

            $cursor = $cursor->parent;
        }
    }

    /**
     * Árbol de red: raíces (equipos sin padre) con sus hijos recursivos.
     */
    public function getTree(): Collection
    {
        return Equipment::query()
            ->roots()
            ->with(['equipmentType', 'ownerClient'])
            ->orderBy('internal_code')
            ->get()
            ->map(fn (Equipment $node) => $this->buildNode($node, 0))
            ->values();
    }

    /**
     * IDs de todos los descendientes (hijos directos e indirectos) de un equipo.
     * Se usa en la UI para no ofrecer el propio subárbol como padre válido y
     * en los tests para verificar el anti-ciclo.
     *
     * @return array<int, int>
     */
    public function descendantIds(Equipment $equipment): array
    {
        $ids = [];
        $queue = [$equipment->id];
        $guard = 0;

        while ($queue !== [] && $guard < static::MAX_DEPTH * 100) {
            $guard++;
            $parentId = array_shift($queue);

            foreach (Equipment::query()->where('parent_id', $parentId)->pluck('id') as $childId) {
                $ids[] = $childId;
                $queue[] = $childId;
            }
        }

        return $ids;
    }

    protected function buildNode(Equipment $node, int $depth): Equipment
    {
        $children = $node->children()
            ->with(['equipmentType', 'ownerClient'])
            ->orderBy('internal_code')
            ->get();

        $mapped = $children
            ->map(fn (Equipment $child) => $depth >= static::MAX_DEPTH ? $child : $this->buildNode($child, $depth + 1))
            ->values();

        $node->setRelation('children', $mapped);

        return $node;
    }
}
