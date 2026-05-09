<?php
declare(strict_types=1);

namespace App\Support;

final class Text
{
    public static function slug(string $value, string $fallbackPrefix = 'item'): string
    {
        $slug = strtolower(trim($value));
        $slug = preg_replace('/[^a-z0-9]+/i', '-', $slug) ?: '';
        $slug = trim($slug, '-');

        if ($slug === '') {
            $slug = $fallbackPrefix . '-' . substr(md5($value . microtime(true)), 0, 8);
        }

        return mb_substr($slug, 0, 120, 'UTF-8');
    }

    public static function color(string $value, string $fallback = '#0f766e'): string
    {
        $value = trim($value);
        if (preg_match('/^#[0-9a-fA-F]{6}$/', $value)) {
            return $value;
        }
        return $fallback;
    }
}

