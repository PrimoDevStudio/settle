<?php

namespace Settle\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Carbon;
use Settle\Exceptions\PaystackException;
use Settle\Paystack;

class Subscription extends Model
{
    public const STATUS_PENDING = 'pending';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_NON_RENEWING = 'non-renewing';

    public const STATUS_ATTENTION = 'attention';

    public const STATUS_COMPLETED = 'completed';

    public const STATUS_CANCELLED = 'cancelled';

    protected $table = 'settle_subscriptions';

    protected $guarded = [];

    protected $hidden = ['email_token'];

    protected function casts(): array
    {
        return [
            'next_payment_at' => 'datetime',
            'ends_at' => 'datetime',
            'amount' => 'integer',
        ];
    }

    public function billable(): MorphTo
    {
        return $this->morphTo();
    }

    public function owner(): MorphTo
    {
        return $this->billable();
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class);
    }

    public function valid(): bool
    {
        return $this->active() || $this->onGracePeriod();
    }

    public function active(): bool
    {
        return $this->status === self::STATUS_ACTIVE;
    }

    /**
     * Paystack retried a renewal and it failed. The customer usually still
     * has access while you chase them, but that is your call.
     */
    public function pastDue(): bool
    {
        return $this->status === self::STATUS_ATTENTION;
    }

    public function onGracePeriod(): bool
    {
        return $this->ends_at !== null && $this->ends_at->isFuture();
    }

    public function cancelled(): bool
    {
        return in_array($this->status, [self::STATUS_CANCELLED, self::STATUS_COMPLETED, self::STATUS_NON_RENEWING], true);
    }

    public function ended(): bool
    {
        return $this->cancelled() && ! $this->onGracePeriod();
    }

    public function scopeValid(Builder $query): void
    {
        $query->where(fn ($q) => $q
            ->where('status', self::STATUS_ACTIVE)
            ->orWhere('ends_at', '>', now()));
    }

    /**
     * Stop future renewals. Access continues until the current period ends.
     */
    public function cancel(): static
    {
        $this->guardRemote();

        app(Paystack::class)->disableSubscription($this->subscription_code, $this->email_token);

        $this->forceFill([
            'status' => self::STATUS_CANCELLED,
            'ends_at' => $this->periodEnd(),
        ])->save();

        return $this;
    }

    /**
     * Stop immediately, with no remaining access.
     */
    public function cancelNow(): static
    {
        $this->guardRemote();

        app(Paystack::class)->disableSubscription($this->subscription_code, $this->email_token);

        $this->forceFill(['status' => self::STATUS_CANCELLED, 'ends_at' => now()])->save();

        return $this;
    }

    public function resume(): static
    {
        if (! $this->onGracePeriod()) {
            throw new \LogicException('Only a subscription that is still in its paid period can be resumed.');
        }

        $this->guardRemote();

        app(Paystack::class)->enableSubscription($this->subscription_code, $this->email_token);

        $this->forceFill(['status' => self::STATUS_ACTIVE, 'ends_at' => null])->save();

        return $this;
    }

    /**
     * Move to another plan. Paystack has no in-place plan change, so the new
     * subscription starts on the current renewal date (no double charge) and
     * the old one is disabled.
     */
    public function swap(string $planCode): static
    {
        $this->guardRemote();

        $customer = $this->billable->paystackCustomer;

        if (! $customer?->authorization_code) {
            throw new PaystackException('A saved card is needed to change plans.');
        }

        $paystack = app(Paystack::class);
        $start = $this->next_payment_at && $this->next_payment_at->isFuture() ? $this->next_payment_at : null;

        $data = $paystack->createSubscription(array_filter([
            'customer' => $customer->customer_code,
            'plan' => $planCode,
            'authorization' => $customer->authorization_code,
            'start_date' => $start?->toIso8601String(),
        ]));

        $paystack->disableSubscription($this->subscription_code, $this->email_token);

        $this->forceFill([
            'subscription_code' => $data['subscription_code'],
            'email_token' => $data['email_token'] ?? null,
            'plan_code' => $planCode,
            'status' => $data['status'] ?? self::STATUS_ACTIVE,
            'amount' => $data['amount'] ?? $this->amount,
            'next_payment_at' => isset($data['next_payment_date']) ? Carbon::parse($data['next_payment_date']) : $start,
            'ends_at' => null,
        ])->save();

        return $this;
    }

    /**
     * A Paystack-hosted page where the customer can update their card.
     */
    public function manageUrl(): string
    {
        $this->guardRemote();

        return app(Paystack::class)->manageSubscriptionLink($this->subscription_code);
    }

    protected function periodEnd(): Carbon
    {
        if ($this->next_payment_at && $this->next_payment_at->isFuture()) {
            return $this->next_payment_at;
        }

        return now()->addDays((int) config('settle.grace_days', 0));
    }

    protected function guardRemote(): void
    {
        if (! $this->subscription_code || ! $this->email_token) {
            throw new PaystackException('This subscription has not been confirmed by Paystack yet.');
        }
    }
}
