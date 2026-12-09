<?php

namespace App\Exceptions\OrderPayment;

use RuntimeException;

class OrderPaymentException extends RuntimeException
{
    /**
     * @param  array<string, mixed>  $context
     */
    public function __construct(
        string $message,
        private readonly string $errorCode = 'ORDER_PAYMENT_ERROR',
        private readonly int $statusCode = 422,
        private readonly array $context = [],
    ) {
        parent::__construct($message, $statusCode);
    }

    public function getErrorCode(): string
    {
        return $this->errorCode;
    }

    public function getStatusCode(): int
    {
        return $this->statusCode;
    }

    /**
     * @return array<string, mixed>
     */
    public function getContext(): array
    {
        return $this->context;
    }
}
