<?php

namespace Settle\Console;

use Illuminate\Console\Command;
use Settle\Models\Subscription;
use Settle\Testing\FakePaystack;

class FakeEventCommand extends Command
{
    protected $signature = 'settle:fake {event : renewal, failed or not-renew} {email : Customer email}';

    protected $description = 'Fake mode: send a renewal, failed renewal or cancellation webhook for a customer';

    public function handle(): int
    {
        if (! config('settle.fake')) {
            $this->error('Fake mode is off. Set SETTLE_FAKE=true first.');

            return self::FAILURE;
        }

        $subscription = Subscription::query()
            ->whereNotNull('subscription_code')
            ->whereHas('billable', fn ($q) => $q->where('email', $this->argument('email')))
            ->latest('id')
            ->first();

        if (! $subscription) {
            $this->error('No confirmed subscription found for that email.');

            return self::FAILURE;
        }

        app(FakePaystack::class)->simulate($subscription->subscription_code, $this->argument('event'));

        $this->info('Sent. Subscription is now '.$subscription->fresh()->status.'.');

        return self::SUCCESS;
    }
}
