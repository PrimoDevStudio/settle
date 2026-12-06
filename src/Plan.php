<?php

namespace Settle;

final class Plan
{
    public function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly ?int $amount = null,
        public readonly ?string $currency = null,
        public readonly ?string $interval = null,
        public readonly ?string $description = null,
        public readonly array $features = [],
        public readonly bool $highlight = false,
    ) {}

    /**
     * The price as a customer would read it, e.g. "R199" or "₦9,000".
     */
    public function price(): ?string
    {
        if ($this->amount === null) {
            return null;
        }

        return Money::format($this->amount, $this->currency ?? (string) config('settle.currency'));
    }

    /**
     * "month", "year" and so on, as used after a slash in "R199 / month".
     */
    public function period(): ?string
    {
        return match ($this->interval) {
            'daily' => 'day',
            'weekly' => 'week',
            'monthly' => 'month',
            'quarterly' => 'quarter',
            'biannually' => 'six months',
            'annually' => 'year',
            default => $this->interval,
        };
    }
}
