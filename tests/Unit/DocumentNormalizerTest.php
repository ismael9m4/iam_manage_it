<?php

namespace Tests\Unit;

use App\Services\DocumentNormalizer;
use PHPUnit\Framework\TestCase;

/**
 * F9-C, D03/D04/D09: normalización y enmascarado de DNI/CUIT.
 */
class DocumentNormalizerTest extends TestCase
{
    // D03 — DNI: solo dígitos, extensión 7-8.

    public function test_dni_normalizes_to_digits(): void
    {
        $this->assertSame('20123456', DocumentNormalizer::normalizeDni('20.123.456'));
        $this->assertSame('20123456', DocumentNormalizer::normalizeDni('20 123 456'));
        $this->assertSame('2012345', DocumentNormalizer::normalizeDni('20.123.45'));
    }

    public function test_dni_null_and_empty(): void
    {
        $this->assertNull(DocumentNormalizer::normalizeDni(null));
        $this->assertNull(DocumentNormalizer::normalizeDni(''));
        $this->assertNull(DocumentNormalizer::normalizeDni('---'));
    }

    public function test_dni_validity(): void
    {
        $this->assertTrue(DocumentNormalizer::isValidDni('20123456'));
        $this->assertTrue(DocumentNormalizer::isValidDni('1234567'));
        $this->assertTrue(DocumentNormalizer::isValidDni('20.123.456'));
        $this->assertFalse(DocumentNormalizer::isValidDni('201234'));   // 6 dígitos
        $this->assertFalse(DocumentNormalizer::isValidDni('201234567')); // 9 dígitos
        $this->assertFalse(DocumentNormalizer::isValidDni(null));
        $this->assertFalse(DocumentNormalizer::isValidDni('abc'));
    }

    // D04 — CUIT: 11 dígitos + estructura, sin checksum AFIP.

    public function test_cuit_normalizes_to_digits(): void
    {
        $this->assertSame('30711111114', DocumentNormalizer::normalizeCuit('30-71111111-4'));
        $this->assertSame('20123456789', DocumentNormalizer::normalizeCuit('20 12345678 9'));
    }

    public function test_cuit_validity_structural(): void
    {
        $this->assertTrue(DocumentNormalizer::isValidCuit('30-71111111-4'));
        $this->assertTrue(DocumentNormalizer::isValidCuit('20711111119'));  // prefijo válido
        $this->assertTrue(DocumentNormalizer::isValidCuit('27111111117'));  // prefijo válido
        $this->assertFalse(DocumentNormalizer::isValidCuit('3071111111'));  // 10 dígitos
        $this->assertFalse(DocumentNormalizer::isValidCuit('307111111115')); // 12 dígitos
        $this->assertFalse(DocumentNormalizer::isValidCuit('11711111115')); // prefijo inválido
        $this->assertFalse(DocumentNormalizer::isValidCuit(null));
        // Sin checksum AFIP: un CUIT con verificación incorrecta NO se rechaza (D04-A).
        $this->assertTrue(DocumentNormalizer::isValidCuit('30711111118'));
    }

    // D09 — enmascarado: primeras 2 + últimas 1 visibles.

    public function test_mask_keeps_only_extremes(): void
    {
        $this->assertSame('20*****6', DocumentNormalizer::mask('20123456'));
        $this->assertSame('12****7', DocumentNormalizer::mask('1234567'));
        $letters = DocumentNormalizer::mask('30711111114');

        $this->assertSame('30', substr($letters, 0, 2));
        $this->assertSame('4', substr($letters, -1));
        $this->assertSame(11, strlen($letters));
        $this->assertStringNotContainsString('71111111', $letters);
    }

    public function test_mask_handles_short_and_null(): void
    {
        $this->assertNull(DocumentNormalizer::mask(null));
        $this->assertSame('***', DocumentNormalizer::mask('123'));
    }
}
