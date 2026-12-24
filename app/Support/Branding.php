<?php

namespace App\Support;

use App\Models\Organization;

/**
 * Resuelve la marca activa (Organization) para documentos, stickers y QR públicos.
 * Un solo documento por organización; como máximo UNA organización activa (Organization.active).
 */
class Branding
{
    protected static ?Organization $resolved = null;

    public static function organization(): ?Organization
    {
        if (static::$resolved === null) {
            static::$resolved = Organization::where('active', true)->orderBy('id')->first();
        }

        return static::$resolved;
    }

    public static function tradeName(): string
    {
        return static::organization()?->trade_name ?? config('app.name', 'IAM Manage It');
    }

    public static function logoPath(): ?string
    {
        return static::organization()?->logo_path;
    }

    public static function legalTextWarranty(): ?string
    {
        return static::organization()?->legal_text_warranty;
    }

    public static function qrPublicContact(): ?string
    {
        return static::organization()?->qr_public_contact;
    }

    public static function reset(): void
    {
        static::$resolved = null;
    }
}
