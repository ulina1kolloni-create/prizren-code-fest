<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class OllamaChatException extends RuntimeException
{
    public function __construct(string $message, ?Throwable $previous = null)
    {
        parent::__construct($message, 0, $previous);
    }
}
