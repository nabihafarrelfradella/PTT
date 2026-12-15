<?php

namespace App\Services;

class AesCryptoService
{
    // 32-byte key (AES-256) - identik dengan AesCryptoHelper.kt di Android
    private const SECRET_KEY = 'MyFinPolinema2026AesSecretKey32B';
    private const CIPHER = 'AES-256-CBC';

    public static function encrypt(?string $plainText): ?string
    {
        if ($plainText === null || $plainText === '') {
            return $plainText;
        }

        $iv = random_bytes(16);
        $cipherRaw = openssl_encrypt(
            $plainText,
            self::CIPHER,
            self::SECRET_KEY,
            OPENSSL_RAW_DATA,
            $iv
        );

        if ($cipherRaw === false) {
            return $plainText;
        }

        return base64_encode($iv . $cipherRaw);
    }

    public static function decrypt(?string $cipherBase64): ?string
    {
        if ($cipherBase64 === null || $cipherBase64 === '') {
            return $cipherBase64;
        }

        $decoded = base64_decode($cipherBase64, true);
        if ($decoded === false || strlen($decoded) <= 16) {
            return $cipherBase64;
        }

        $iv = substr($decoded, 0, 16);
        $cipherRaw = substr($decoded, 16);

        $plainText = openssl_decrypt(
            $cipherRaw,
            self::CIPHER,
            self::SECRET_KEY,
            OPENSSL_RAW_DATA,
            $iv
        );

        return $plainText === false ? $cipherBase64 : $plainText;
    }

    public static function decryptIfNeeded(?string $value, bool $isEncrypted = false): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }
        if ($isEncrypted) {
            return self::decrypt($value);
        }
        return $value;
    }
}
