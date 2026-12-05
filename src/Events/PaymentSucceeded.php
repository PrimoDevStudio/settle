<?php

namespace Settle\Events;

use Settle\Models\Payment;

class PaymentSucceeded
{
    public function __construct(public readonly Payment $payment, public readonly array $payload) {}
}
