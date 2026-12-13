<?php

namespace App\Services;

use Composer\CaBundle\CaBundle;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class NeonAuthService
{
    /**
     * Verifikasi JWT EdDSA (Ed25519) yang diterbitkan oleh Neon Auth (Managed Better Auth).
     *
     * @return array<string, mixed>
     */
    public function verifyToken(string $jwt): array
    {
        $parts = explode('.', trim($jwt));
        if (count($parts) !== 3) {
            throw new RuntimeException('Format token Neon Auth tidak valid.');
        }

        [$headerB64, $payloadB64, $signatureB64] = $parts;
        $header = json_decode($this->base64UrlDecode($headerB64), true);
        $claims = json_decode($this->base64UrlDecode($payloadB64), true);
        $signature = $this->base64UrlDecode($signatureB64);

        if (! is_array($header) || ! is_array($claims) || ($header['alg'] ?? null) !== 'EdDSA') {
            throw new RuntimeException('Algoritma atau payload token tidak valid.');
        }

        if (! isset($claims['exp']) || (int) $claims['exp'] <= time()) {
            throw new RuntimeException('Token Neon Auth sudah kedaluwarsa.');
        }

        $baseUrl = (string) config('neon.auth_base_url');
        if ($baseUrl !== '') {
            $parsed = parse_url($baseUrl);
            $expectedOrigin = isset($parsed['scheme'], $parsed['host'])
                ? $parsed['scheme'].'://'.$parsed['host'].(isset($parsed['port']) ? ':'.$parsed['port'] : '')
                : rtrim($baseUrl, '/');
            $issuer = rtrim((string) ($claims['iss'] ?? ''), '/');
            if ($issuer !== $expectedOrigin && $issuer !== rtrim($baseUrl, '/')) {
                throw new RuntimeException('Issuer token Neon Auth tidak cocok.');
            }
        }

        $jwks = $this->fetchJwks();
        $kid = $header['kid'] ?? null;

        foreach ($jwks as $key) {
            if (($key['kty'] ?? null) !== 'OKP' || ($key['crv'] ?? null) !== 'Ed25519' || empty($key['x'])) {
                continue;
            }
            if ($kid !== null && isset($key['kid']) && $key['kid'] !== $kid) {
                continue;
            }

            $publicKey = $this->base64UrlDecode((string) $key['x']);
            if (strlen($publicKey) !== SODIUM_CRYPTO_SIGN_PUBLICKEYBYTES || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
                continue;
            }

            if (sodium_crypto_sign_verify_detached($signature, $headerB64.'.'.$payloadB64, $publicKey)) {
                return $claims;
            }
        }

        throw new RuntimeException('Tanda tangan token Neon Auth tidak valid.');
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function fetchJwks(): array
    {
        $jwksUrl = (string) config('neon.auth_jwks_url');
        if ($jwksUrl === '') {
            throw new RuntimeException('NEON_AUTH_JWKS_URL belum dikonfigurasi.');
        }

        return Cache::remember('neon_auth_jwks_'.md5($jwksUrl), now()->addMinutes(5), function () use ($jwksUrl) {
            $response = Http::withOptions([
                'verify' => CaBundle::getSystemCaRootBundlePath(),
            ])->timeout(10)->acceptJson()->get($jwksUrl)->throw();

            return $response->json('keys', []);
        });
    }

    private function base64UrlDecode(string $value): string
    {
        $padded = strtr($value, '-_', '+/');
        $remainder = strlen($padded) % 4;
        if ($remainder > 0) {
            $padded .= str_repeat('=', 4 - $remainder);
        }

        $decoded = base64_decode($padded, true);
        if ($decoded === false) {
            throw new RuntimeException('Data base64url token tidak valid.');
        }

        return $decoded;
    }
}
