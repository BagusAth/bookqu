<?php

declare(strict_types=1);

namespace App\Domain\Auth;

/**
 * Single-use recovery codes for a lost authenticator (BQ-177, D-031). Only SHA-256 hashes are
 * stored; each code carries 50 random bits, so a fast hash is enough.
 */
final class RecoveryCodes
{
    public const COUNT = 8;

    private const ALPHABET = 'abcdefghjkmnpqrstuvwxyz23456789';

    /**
     * @return list<string> plain codes such as `k7m2p-9qx4t`, shown to the admin once
     */
    public static function generate(int $count = self::COUNT): array
    {
        $codes = [];
        while (count($codes) < $count) {
            $codes[] = self::randomPart().'-'.self::randomPart();
            $codes = array_values(array_unique($codes));
        }

        return $codes;
    }

    /**
     * @param  list<string>  $codes
     * @return list<string>
     */
    public static function hashAll(array $codes): array
    {
        return array_map(self::hash(...), $codes);
    }

    public static function hash(string $code): string
    {
        return hash('sha256', self::normalize($code));
    }

    /**
     * The stored hashes without the one that matches `$code`, or null when none matches.
     *
     * @param  list<string>  $hashes
     * @return list<string>|null
     */
    public static function consume(array $hashes, string $code): ?array
    {
        if (preg_match('/^[a-z0-9]{5}-?[a-z0-9]{5}$/', self::normalize($code)) !== 1) {
            return null;
        }

        $candidate = self::hash($code);
        foreach ($hashes as $index => $hash) {
            if (hash_equals($hash, $candidate)) {
                unset($hashes[$index]);

                return array_values($hashes);
            }
        }

        return null;
    }

    private static function normalize(string $code): string
    {
        $compact = strtolower((string) preg_replace('/[\s-]+/', '', $code));

        return strlen($compact) === 10 ? substr($compact, 0, 5).'-'.substr($compact, 5) : $compact;
    }

    private static function randomPart(): string
    {
        $part = '';
        for ($i = 0; $i < 5; $i++) {
            $part .= self::ALPHABET[random_int(0, strlen(self::ALPHABET) - 1)];
        }

        return $part;
    }
}
