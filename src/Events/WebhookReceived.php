<?php

namespace Settle\Events;

class WebhookReceived
{
    public function __construct(public readonly array $payload) {}
}
