<?php

namespace App\Services;

class RegistrationCode
{
    private const CHARACTERS = 'ABCDEFGHJKMNPQRSTUVWXYZ23456789';

    public const PATTERN = '/\APY['.self::CHARACTERS.']{4}\z/i';

    public const FORMAT = 'py6';

    public static function generate(): string
    {
        $code = 'PY';
        for ($index = 0; $index < 4; $index++) {
            $code .= self::CHARACTERS[random_int(0, strlen(self::CHARACTERS) - 1)];
        }

        return $code;
    }

    public static function hash(string $code): string
    {
        return hash_hmac('sha256', strtoupper(trim($code)), config('app.key'));
    }

    public static function isActive(array $invite, array $usedHashes, int $now): bool
    {
        return ($invite['format'] ?? null) === self::FORMAT
            && is_string($invite['hash'] ?? null)
            && is_int($invite['expires_at'] ?? null)
            && $invite['expires_at'] > $now
            && ! isset($usedHashes[$invite['hash']]);
    }
}
