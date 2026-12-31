<?php

namespace App\Exceptions;

use Exception;
use Throwable;

class GatewayQrException extends Exception
{
    public function __construct(
        string $message,
        public readonly ?string $transactionId = null,
        ?Throwable $previous = null,
    ) {
        parent::__construct($message, 0, $previous);
    }
}
