<?php
declare(strict_types=1);

final class PasswordService
{
    private const ITERATIONS = 65536;
    private const KEY_LENGTH = 32;

    public static function hash(string $password): string
    {
        $salt = random_bytes(16);
        $hash = hash_pbkdf2('sha256', $password, $salt, self::ITERATIONS, self::KEY_LENGTH, true);

        return self::ITERATIONS . ':' . base64_encode($salt) . ':' . base64_encode($hash);
    }

    public static function verify(string $password, string $stored): bool
    {
        $parts = explode(':', $stored);
        if (count($parts) !== 3) {
            return false;
        }

        [$iterations, $saltB64, $hashB64] = $parts;
        $salt = base64_decode($saltB64, true);
        $expected = base64_decode($hashB64, true);
        if ($salt === false || $expected === false || (int) $iterations <= 0) {
            return false;
        }

        $actual = hash_pbkdf2('sha256', $password, $salt, (int) $iterations, strlen($expected), true);
        return hash_equals($expected, $actual);
    }
}