<?php

namespace Settle\Events;

use Settle\Models\Payment;
use Settle\Models\Subscription;

class SubscriptionRenewed
{
    public function __construct(public readonly Subscription $subscription, public readonly Payment $payment) {}
}
