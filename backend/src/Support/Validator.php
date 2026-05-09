<?php
declare(strict_types=1);

namespace App\Support;

final class Validator
{
    public static function requiredString(mixed $value, string $field, int $max = 255, int $min = 1): string
    {
        $string = trim((string) $value);
        if ($string === '') {
            throw new AppException($field . '不能为空');
        }
        if (mb_strlen($string, 'UTF-8') < $min || mb_strlen($string, 'UTF-8') > $max) {
            throw new AppException($field . '长度需在 ' . $min . ' 到 ' . $max . ' 个字符之间');
        }
        return $string;
    }

    public static function optionalString(mixed $value, string $field, int $max = 255): ?string
    {
        $string = trim((string) ($value ?? ''));
        if ($string === '') {
            return null;
        }
        if (mb_strlen($string, 'UTF-8') > $max) {
            throw new AppException($field . '不能超过 ' . $max . ' 个字符');
        }
        return $string;
    }

    public static function optionalEmail(mixed $value): ?string
    {
        $email = self::optionalString($value, '邮箱', 120);
        if ($email === null) {
            return null;
        }
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            throw new AppException('请输入正确的邮箱格式');
        }
        return $email;
    }

    public static function optionalPhone(mixed $value): ?string
    {
        $phone = self::optionalString($value, '手机号', 30);
        if ($phone === null) {
            return null;
        }
        if (!preg_match('/^1[3-9]\d{9}$/', $phone)) {
            throw new AppException('请输入正确的手机号');
        }
        return $phone;
    }

    public static function integer(mixed $value, string $field, int $min = PHP_INT_MIN, int $max = PHP_INT_MAX): int
    {
        if ($value === null || $value === '') {
            throw new AppException($field . '不能为空');
        }
        if (filter_var($value, FILTER_VALIDATE_INT) === false) {
            throw new AppException($field . '必须是整数');
        }
        $int = (int) $value;
        if ($int < $min || $int > $max) {
            throw new AppException($field . '超出允许范围');
        }
        return $int;
    }

    public static function boolean(mixed $value): bool
    {
        return filter_var($value, FILTER_VALIDATE_BOOL, FILTER_NULL_ON_FAILURE) ?? false;
    }

    public static function inArray(mixed $value, array $allowed, string $field): string
    {
        $string = trim((string) $value);
        if (!in_array($string, $allowed, true)) {
            throw new AppException($field . '取值不合法');
        }
        return $string;
    }
}

