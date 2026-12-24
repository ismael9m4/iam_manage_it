<?php

namespace App\Services\Chat;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Throwable;

/**
 * Verifica el bearer token que Google Chat envía en `Authorization` (D088).
 *
 * Documentación oficial: https://developers.google.com/workspace/chat/verify-requests-from-chat
 *
 * - Audiencia = número de proyecto: JWT autofirmado por chat@system.gserviceaccount.com
 *   (iss = chat@system.gserviceaccount.com, aud = número de proyecto).
 * - Audiencia = URL del endpoint: ID token OIDC firmado por Google
 *   (iss = accounts.google.com, aud = URL, email = chat@system.gserviceaccount.com, email_verified).
 *
 * Firma RS256 verificada con OpenSSL contra los certificados públicos de Google
 * (cacheados según Cache-Control). Sin dependencias nuevas. Nunca registra el token.
 */
class GoogleChatTokenVerifier
{
    public const CHAT_ISSUER = 'chat@system.gserviceaccount.com';

    public const CHAT_CERTS_URL = 'https://www.googleapis.com/service_accounts/v1/metadata/x509/chat@system.gserviceaccount.com';

    public const OIDC_CERTS_URL = 'https://www.googleapis.com/oauth2/v1/certs';

    /** Tolerancia de reloj para exp/iat/nbf. */
    private const LEEWAY_SECONDS = 60;

    /**
     * @return bool true sólo si firma, emisor, audiencia y vigencia son válidos.
     */
    public function verify(string $jwt, string $audience, ?string $expectedEmail = null): bool
    {
        if ($audience === '' || substr_count($jwt, '.') !== 2) {
            return false;
        }

        [$encodedHeader, $encodedPayload, $encodedSignature] = explode('.', $jwt);

        $header = $this->decodeJson($encodedHeader);
        $payload = $this->decodeJson($encodedPayload);
        $signature = $this->base64UrlDecode($encodedSignature);

        if ($header === null || $payload === null || $signature === null) {
            return false;
        }

        // Sólo RS256: impide el downgrade a "none"/HS256.
        if (($header['alg'] ?? null) !== 'RS256' || ! is_string($header['kid'] ?? null)) {
            return false;
        }

        $isIdToken = $this->isUrlAudience($audience);
        $certs = $this->certificates($isIdToken ? self::OIDC_CERTS_URL : self::CHAT_CERTS_URL);
        $pem = $certs[$header['kid']] ?? null;
        if (! is_string($pem)) {
            return false;
        }

        $publicKey = openssl_pkey_get_public($pem);
        if ($publicKey === false) {
            return false;
        }

        if (openssl_verify($encodedHeader.'.'.$encodedPayload, $signature, $publicKey, OPENSSL_ALGO_SHA256) !== 1) {
            return false;
        }

        if (! $this->claimsAreValid($payload, $audience, $isIdToken, $expectedEmail ?: self::CHAT_ISSUER)) {
            return false;
        }

        return true;
    }

    /** @param array<string, mixed> $payload */
    private function claimsAreValid(array $payload, string $audience, bool $isIdToken, string $expectedEmail): bool
    {
        $now = time();
        $exp = $payload['exp'] ?? null;
        $iat = $payload['iat'] ?? null;
        $nbf = $payload['nbf'] ?? null;

        if (! is_numeric($exp) || (int) $exp < $now - self::LEEWAY_SECONDS) {
            return false;
        }
        if (is_numeric($iat) && (int) $iat > $now + self::LEEWAY_SECONDS) {
            return false;
        }
        if (is_numeric($nbf) && (int) $nbf > $now + self::LEEWAY_SECONDS) {
            return false;
        }

        $aud = $payload['aud'] ?? null;
        $audiences = is_array($aud) ? $aud : [$aud];
        if (! in_array($audience, array_map('strval', $audiences), true)) {
            return false;
        }

        if ($isIdToken) {
            return in_array($payload['iss'] ?? null, ['https://accounts.google.com', 'accounts.google.com'], true)
                && hash_equals($expectedEmail, (string) ($payload['email'] ?? ''))
                && ($payload['email_verified'] ?? false) === true;
        }

        return hash_equals(self::CHAT_ISSUER, (string) ($payload['iss'] ?? ''));
    }

    private function isUrlAudience(string $audience): bool
    {
        return str_starts_with($audience, 'https://') || str_starts_with($audience, 'http://');
    }

    /** @return array<string, string> kid => certificado PEM */
    private function certificates(string $url): array
    {
        $cacheKey = 'google_chat_certs:'.sha1($url);
        $cached = Cache::get($cacheKey);
        if (is_array($cached) && $cached !== []) {
            return $cached;
        }

        try {
            $response = Http::timeout(5)->acceptJson()->get($url);
        } catch (Throwable) {
            return [];
        }

        if (! $response->successful() || ! is_array($response->json())) {
            return [];
        }

        $certs = array_filter($response->json(), fn ($value, $key) => is_string($key) && is_string($value), ARRAY_FILTER_USE_BOTH);

        $ttl = 3600;
        if (preg_match('/max-age=(\d+)/', (string) $response->header('Cache-Control'), $m)) {
            $ttl = max(60, min((int) $m[1], 86400));
        }
        if ($certs !== []) {
            Cache::put($cacheKey, $certs, $ttl);
        }

        return $certs;
    }

    /** @return array<string, mixed>|null */
    private function decodeJson(string $segment): ?array
    {
        $raw = $this->base64UrlDecode($segment);
        if ($raw === null) {
            return null;
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : null;
    }

    private function base64UrlDecode(string $value): ?string
    {
        $remainder = strlen($value) % 4;
        if ($remainder !== 0) {
            $value .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode(strtr($value, '-_', '+/'), true);

        return $decoded === false ? null : $decoded;
    }
}
