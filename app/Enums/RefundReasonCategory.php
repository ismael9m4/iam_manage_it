<?php

namespace App\Enums;

/**
 * Categorías de motivo de un reintegro (DATABASE.md, refunds.reason_category).
 */
enum RefundReasonCategory: string
{
    case DuplicatePayment = 'duplicate_payment';
    case IncorrectCharge = 'incorrect_charge';
    case ServiceCancellation = 'service_cancellation';
    case CreditBalance = 'credit_balance';
    case AdminError = 'admin_error';
    case Other = 'other';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }

    public function label(): string
    {
        return match ($this) {
            self::DuplicatePayment => 'Pago duplicado',
            self::IncorrectCharge => 'Cargo incorrecto',
            self::ServiceCancellation => 'Cancelación de servicio',
            self::CreditBalance => 'Saldo a favor',
            self::AdminError => 'Error administrativo',
            self::Other => 'Otro',
        };
    }
}
