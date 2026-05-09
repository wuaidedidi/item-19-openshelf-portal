<?php
declare(strict_types=1);

namespace App\Support;

final class Response
{
    public static function json(array $payload, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    public static function success(mixed $data = null, string $message = '操作成功'): void
    {
        self::json([
            'code' => 200,
            'message' => $message,
            'data' => $data,
        ]);
    }

    public static function fail(string $message, int $status = 400, int $code = 400, mixed $data = null): void
    {
        self::json([
            'code' => $code,
            'message' => $message,
            'data' => $data,
        ], $status);
    }

    public static function html(string $html, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: text/html; charset=utf-8');
        echo $html;
    }
}

