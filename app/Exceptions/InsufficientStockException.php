<?php

namespace App\Exceptions;

use RuntimeException;

class InsufficientStockException extends RuntimeException
{
    public function __construct(
        string $message,
        public readonly ?int $dishId = null,
        public readonly ?int $available = null,
    ) {
        parent::__construct($message);
    }
}
