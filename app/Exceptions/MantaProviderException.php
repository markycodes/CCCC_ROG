<?php

namespace App\Exceptions;

use RuntimeException;
use Throwable;

class MantaProviderException extends RuntimeException
{
    public function __construct(
        string $message,
        ?Throwable $previous = null,
        public readonly ?int $statusCode = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
