<?php
declare(strict_types=1);

namespace App\Support;

final class Password
{
    private const ITERATIONS = 120000;

    public static function hash(string $password, ?string $salt = null): string
    {
        $salt = $salt ?? bin2hex(random_bytes(8));
        $digest = hash_pbkdf2('sha256', $password, $salt, self::ITERATIONS, 32, true);
        return sprintf(
            'pbkdf2_sha256$%d$%s$%s',
            self::ITERATIONS,
            $salt,
            base64_encode($digest)
        );
    }

    public static function verify(string $password, string $stored): bool
    {
        if (str_starts_with($stored, 'pbkdf2_sha256$')) {
            $parts = explode('$', $stored, 4);
            if (count($parts) !== 4) {
                return false;
            }

            [, $iterations, $salt, $encoded] = $parts;
            $digest = hash_pbkdf2('sha256', $password, $salt, (int) $iterations, 32, true);
            return hash_equals($encoded, base64_encode($digest));
        }

        if (password_get_info($stored)['algo'] !== 0) {
            return password_verify($password, $stored);
        }

        return false;
    }
}

