<?php

namespace Settle\Events;

use Settle\Models\Subscription;

class SubscriptionCreated
{
    public function __construct(public readonly Subscription $subscription, public readonly array $payload) {}
}
