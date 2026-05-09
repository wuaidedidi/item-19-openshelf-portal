<?php
declare(strict_types=1);

namespace App\Support;

final class Request
{
    public function __construct(
        public readonly string $method,
        public readonly string $path,
        public readonly array $query,
        public readonly array $headers,
        private readonly ?array $jsonBody,
        private readonly array $postBody,
        public readonly array $files
    ) {
    }

    public static function fromGlobals(): self
    {
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/';
        $body = file_get_contents('php://input') ?: '';
        $contentType = strtolower($_SERVER['CONTENT_TYPE'] ?? '');
        $json = null;
        if (str_contains($contentType, 'application/json') && $body !== '') {
            $decoded = json_decode($body, true);
            $json = is_array($decoded) ? $decoded : [];
        }

        return new self(
            strtoupper($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $path,
            $_GET,
            self::collectHeaders(),
            $json,
            $_POST,
            $_FILES
        );
    }

    public static function collectHeaders(): array
    {
        $headers = [];
        foreach ($_SERVER as $key => $value) {
            if (str_starts_with($key, 'HTTP_')) {
                $name = strtolower(str_replace('_', '-', substr($key, 5)));
                $headers[$name] = $value;
            }
        }

        return $headers;
    }

    public function input(string $key, mixed $default = null): mixed
    {
        if (is_array($this->jsonBody) && array_key_exists($key, $this->jsonBody)) {
            return $this->jsonBody[$key];
        }

        if (array_key_exists($key, $this->postBody)) {
            return $this->postBody[$key];
        }

        return $this->query[$key] ?? $default;
    }

    public function all(): array
    {
        return array_merge($this->query, $this->postBody, is_array($this->jsonBody) ? $this->jsonBody : []);
    }

    public function file(string $key): ?array
    {
        if (!isset($this->files[$key]) || !is_array($this->files[$key])) {
            return null;
        }

        return $this->files[$key];
    }
}

