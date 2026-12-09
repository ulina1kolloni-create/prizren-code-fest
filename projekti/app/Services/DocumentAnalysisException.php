<?php

namespace App\Services;

use RuntimeException;
use Throwable;

class DocumentAnalysisException extends RuntimeException
{
    public function __construct(
        string $message,
        ?Throwable $previous = null,
        public readonly ?string $userMessageKey = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
