<?php

namespace App\Exceptions;

use Exception;

class SimrsApiException extends Exception
{
    protected array $context;

    public function __construct(string $message = "", int $code = 0, ?Throwable $previous = null, array $context = [])
    {
        parent::__construct($message, $code, $previous);
        $this->context = $context;
    }

    public function getContext(): array
    {
        return $this->context;
    }

    public function report(): void
    {
        \Log::error('SIMRS API Exception: ' . $this->getMessage(), [
            'code' => $this->getCode(),
            'context' => $this->context,
            'trace' => $this->getTraceAsString(),
        ]);
    }
}
