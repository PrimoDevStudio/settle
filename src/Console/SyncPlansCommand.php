<?php

namespace Settle\Console;

use Illuminate\Console\Command;
use Settle\Paystack;

class SyncPlansCommand extends Command
{
    protected $signature = 'settle:plans';

    protected $description = 'List the plans on your Paystack account';

    public function handle(Paystack $paystack): int
    {
        $plans = $paystack->plans();

        if ($plans === []) {
            $this->warn('No plans found. Create one in the Paystack dashboard first.');

            return self::SUCCESS;
        }

        $this->table(
            ['Code', 'Name', 'Interval', 'Amount', 'Currency'],
            collect($plans)->map(fn ($p) => [
                $p['plan_code'],
                $p['name'],
                $p['interval'],
                number_format(($p['amount'] ?? 0) / 100, 2),
                $p['currency'] ?? '',
            ])->all(),
        );

        return self::SUCCESS;
    }
}
