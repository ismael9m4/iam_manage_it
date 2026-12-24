<?php

namespace App\Services;

/**
 * Normalización central de documentos (F9-C, D03/D04/D09).
 *
 * - DNI (D03): solo dígitos, sin puntos ni espacios; extensión válida 7 u 8 dígitos.
 * - CUIT (D04): solo dígitos, sin guiones; validación estructural (11 dígitos + prefijo),
 *   sin checksum AFIP.
 * - Enmascarado (D09): primeras 2 + últimas 1 dígito visibles, el resto asteriscos.
 *   El valor guardado se almacena SIEMPRE normalizado (dígitos).
 */
class DocumentNormalizer
{
    /** Prefijos de CUIT válidos (validación estructural, sin checksum). */
    public const CUIT_PREFIXES = ['20', '23', '24', '27', '30', '33', '34'];

    public static function digits(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $digits = preg_replace('/\D/', '', $value);

        return $digits === '' ? null : $digits;
    }

    public static function normalizeDni(?string $value): ?string
    {
        return static::digits($value);
    }

    public static function isValidDni(?string $value): bool
    {
        $digits = static::normalizeDni($value);

        return $digits !== null && preg_match('/^\d{7,8}$/', $digits) === 1;
    }

    public static function normalizeCuit(?string $value): ?string
    {
        return static::digits($value);
    }

    public static function isValidCuit(?string $value): bool
    {
        $digits = static::normalizeCuit($value);

        if ($digits === null || preg_match('/^\d{11}$/', $digits) !== 1) {
            return false;
        }

        return in_array(substr($digits, 0, 2), static::CUIT_PREFIXES, true);
    }

    public static function mask(?string $value): ?string
    {
        $digits = static::digits($value);

        if ($digits === null) {
            return null;
        }

        $length = strlen($digits);

        if ($length <= 3) {
            return str_repeat('*', $length);
        }

        return substr($digits, 0, 2).str_repeat('*', $length - 3).substr($digits, -1);
    }
}
