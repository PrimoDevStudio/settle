<?php

namespace Settle;

use Illuminate\Contracts\Support\Responsable;
use Illuminate\Http\RedirectResponse;

class Checkout implements Responsable
{
    public function __construct(
        public readonly string $url,
        public readonly string $reference,
    ) {}

    public function toResponse($request): RedirectResponse
    {
        return new RedirectResponse($this->url);
    }

    public function redirect(): RedirectResponse
    {
        return new RedirectResponse($this->url);
    }
}
