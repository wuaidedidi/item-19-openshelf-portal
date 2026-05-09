<?php
declare(strict_types=1);

namespace App\Support;

use RuntimeException;

final class AppException extends RuntimeException
{
    public function __construct(
        string $message,
        private readonly int $httpStatus = 400,
        private readonly int $codeValue = 400,
        private readonly mixed $data = null
    ) {
        parent::__construct($message, $codeValue);
    }

    public function httpStatus(): int
    {
        return $this->httpStatus;
    }

    public function codeValue(): int
    {
        return $this->code;
    }

    public function data(): mixed
    {
        return $this->data;
    }
}

