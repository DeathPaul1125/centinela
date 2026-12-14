<?php

namespace App\Services;

use RuntimeException;

/**
 * Firma licencias con la clave privada Ed25519 del fabricante.
 *
 * Formato del token (el mismo que verifica Centinela):
 *   base64url(JSON de datos) . base64url(firma Ed25519 del primer tramo)
 */
class LicenseSigner
{
    /** Semilla de 32 bytes, o null si no hay clave configurada o no es valida. */
    private function seed(): ?string
    {
        $hex = config('licenses.private_key');

        if (! $hex && ($path = config('licenses.private_key_path'))) {
            if (! str_starts_with($path, '/') && ! preg_match('/^[A-Za-z]:[\\\\\/]/', $path)) {
                $path = base_path($path);
            }
            $hex = is_readable($path) ? file_get_contents($path) : null;
        }

        $hex = trim((string) $hex);
        if (strlen($hex) !== 64 || ! ctype_xdigit($hex)) {
            return null;
        }

        return hex2bin($hex);
    }

    public function configured(): bool
    {
        return $this->seed() !== null;
    }

    /** Clave publica (hex) que corresponde a la privada configurada. */
    public function publicKeyHex(): ?string
    {
        $seed = $this->seed();
        if ($seed === null) {
            return null;
        }

        return bin2hex(sodium_crypto_sign_publickey(sodium_crypto_sign_seed_keypair($seed)));
    }

    /** Firma los datos de una licencia y devuelve el token. */
    public function sign(array $claims): string
    {
        $seed = $this->seed();
        if ($seed === null) {
            throw new RuntimeException('No hay una clave privada de licencias configurada (LICENSE_PRIVATE_KEY).');
        }

        $secret = sodium_crypto_sign_secretkey(sodium_crypto_sign_seed_keypair($seed));
        $payload = self::b64url(json_encode($claims, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
        $signature = sodium_crypto_sign_detached($payload, $secret);
        // Sin la extension sodium se usa paragonie/sodium_compat, que no puede
        // borrar memoria y lanza una excepcion en sodium_memzero.
        if (extension_loaded('sodium')) {
            sodium_memzero($secret);
        }

        return $payload.'.'.self::b64url($signature);
    }

    /** Datos de un token si su firma es de esta clave; null si no. */
    public function verify(string $token): ?array
    {
        $public = $this->publicKeyHex();
        $parts = explode('.', trim($token));
        if ($public === null || count($parts) !== 2) {
            return null;
        }

        $signature = self::b64urlDecode($parts[1]);
        if ($signature === null || strlen($signature) !== SODIUM_CRYPTO_SIGN_BYTES) {
            return null;
        }
        if (! sodium_crypto_sign_verify_detached($signature, $parts[0], hex2bin($public))) {
            return null;
        }

        $claims = json_decode((string) self::b64urlDecode($parts[0]), true);

        return is_array($claims) ? $claims : null;
    }

    private static function b64url(string $bytes): string
    {
        return rtrim(strtr(base64_encode($bytes), '+/', '-_'), '=');
    }

    private static function b64urlDecode(string $text): ?string
    {
        $bytes = base64_decode(strtr($text, '-_', '+/'), true);

        return $bytes === false ? null : $bytes;
    }
}
