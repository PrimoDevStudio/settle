<?php

namespace Settle\Exceptions;

use RuntimeException;

class PaystackException extends RuntimeException
{
    public function __construct(string $message, int $code = 0, public readonly array $response = [])
    {
        parent::__construct($message, $code);
    }
}
