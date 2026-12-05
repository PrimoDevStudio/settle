<?php

namespace Settle\Events;

class WebhookHandled
{
    public function __construct(public readonly array $payload) {}
}
