<?php

namespace Settle\Events;

use Settle\Models\Subscription;

class InvoicePaymentFailed
{
    public function __construct(public readonly Subscription $subscription, public readonly array $payload) {}
}
