<?php

namespace App\Enums;

/**
 * Estado de PROCESO del presupuesto (STATE-MACHINES.md Budget, D021).
 * draft|sent|approved|rejected|expired|converted; converted/rejected/expired son terminales.
 */
enum BudgetStatus: string
{
    case Draft = 'draft';
    case Sent = 'sent';
    case Approved = 'approved';
    case Rejected = 'rejected';
    case Expired = 'expired';
    case Converted = 'converted';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::Draft => 'Borrador',
            self::Sent => 'Enviado',
            self::Approved => 'Aprobado',
            self::Rejected => 'Rechazado',
            self::Expired => 'Vencido',
            self::Converted => 'Convertido en trabajo',
        };
    }

    /**
     * Transiciones válidas según STATE-MACHINES.md Budget.
     * converted/rejected/expired son terminales: no admiten transiciones de salida.
     *
     * @return array<int, self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::Draft => [self::Sent],
            self::Sent => [self::Approved, self::Rejected, self::Expired],
            self::Approved => [self::Converted],
            self::Rejected, self::Expired, self::Converted => [],
        };
    }

    public function canTransitionTo(self $to): bool
    {
        return in_array($to, $this->allowedTransitions(), true);
    }

    public function isTerminal(): bool
    {
        return in_array($this, [self::Rejected, self::Expired, self::Converted], true);
    }

    /**
     * Permiso requerido para una transición (STATE-MACHINES.md Budget).
     * Convención budgets.{action}; expired es SISTEMA (scheduler, sin usuario).
     */
    public static function actionFor(self $from, self $to): string
    {
        if ($to === self::Sent) {
            return 'budgets.send';
        }

        if ($to === self::Approved) {
            return 'budgets.approve';
        }

        if ($to === self::Rejected) {
            return 'budgets.reject';
        }

        if ($to === self::Converted) {
            return 'budgets.convert';
        }

        if ($to === self::Expired) {
            return 'budgets.expire';
        }

        return 'budgets.update';
    }
}
