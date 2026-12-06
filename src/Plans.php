<?php

namespace Settle;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Throwable;

/**
 * The plans you sell. Names, descriptions and features come from
 * config('settle.plans'); amounts and intervals come from Paystack so they
 * cannot drift from what customers are actually charged.
 */
class Plans
{
    public function __construct(protected Paystack $paystack) {}

    /**
     * @return Collection<int, Plan>
     */
    public function all(): Collection
    {
        $remote = $this->remote();

        return collect(config('settle.plans', []))->map(function (array $plan, string $code) use ($remote) {
            $live = $remote[$code] ?? [];

            return new Plan(
                code: $code,
                name: $plan['name'] ?? $live['name'] ?? $code,
                amount: isset($live['amount']) ? (int) $live['amount'] : ($plan['amount'] ?? null),
                currency: $live['currency'] ?? $plan['currency'] ?? null,
                interval: $live['interval'] ?? $plan['interval'] ?? null,
                description: $plan['description'] ?? null,
                features: $plan['features'] ?? [],
                highlight: (bool) ($plan['highlight'] ?? false),
            );
        })->values();
    }

    public function find(?string $code): ?Plan
    {
        return $code === null ? null : $this->all()->firstWhere('code', $code);
    }

    public function has(?string $code): bool
    {
        return $this->find($code) !== null;
    }

    public function forget(): void
    {
        Cache::forget($this->cacheKey());
    }

    /**
     * @return array<string, array>
     */
    protected function remote(): array
    {
        if (config('settle.plans') === []) {
            return [];
        }

        try {
            return Cache::remember($this->cacheKey(), now()->addMinutes(30), fn () => collect($this->paystack->plans())
                ->keyBy('plan_code')
                ->map(fn ($p) => array_intersect_key($p, array_flip(['name', 'amount', 'currency', 'interval'])))
                ->all());
        } catch (Throwable $e) {
            // The pricing page should still render if Paystack is slow or the
            // key is missing; amounts from config are used instead.
            report($e);

            return [];
        }
    }

    protected function cacheKey(): string
    {
        return 'settle:plans:'.md5((string) config('settle.secret'));
    }
}
