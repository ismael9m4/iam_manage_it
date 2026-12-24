<?php

namespace App\Actions\Chat;

use App\Models\InventoryDetection;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Carbon;

class InventoryCoverageCommand implements ChatCommand
{
    public function __construct(private readonly InventoryService $inventory) {}

    public function name(): string
    {
        return 'inventario_cobertura';
    }

    public function match(string $text): ?array
    {
        return preg_match('/^inventario\s+cobertura(?:\s+(\d{4}-(?:0[1-9]|1[0-2])))?$/iu', $text, $m)
            ? [$m[1] ?? '']
            : null;
    }

    public function requiresIdentity(): bool
    {
        return true;
    }

    public function handle(ChatContext $context, array $matches): ChatReply
    {
        if (! $context->user->can('viewAny', InventoryDetection::class)) {
            return ChatReply::denied('No tiene permiso para consultar inventario.');
        }

        $month = $matches[0] !== '' ? $matches[0] : now()->format('Y-m');
        $start = Carbon::createFromFormat('Y-m-d', $month.'-01')->startOfMonth();

        // Sólo agregados: nunca filas, responsables ni datos de terceros.
        $summary = $this->inventory->coverageSummary([
            'from' => $start->toDateString(),
            'to' => $start->copy()->endOfMonth()->toDateString(),
        ]);

        return ChatReply::ok(sprintf(
            'Cobertura de inventario %s: %s%% (%d de %d activos detectados con responsable; %d identificados).',
            $start->format('Y-m'),
            number_format($summary['percent'], 2, ',', '.'),
            $summary['covered'],
            $summary['total'],
            $summary['identified']
        ));
    }
}
