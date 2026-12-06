<?php

namespace Settle\Tests;

use Settle\Settle;

abstract class FakeTestCase extends TestCase
{
    protected function defineEnvironment($app): void
    {
        parent::defineEnvironment($app);

        $app['config']->set('settle.fake', true);
        $app['config']->set('settle.currency', 'ZAR');
        $app['config']->set('cache.default', 'array');
        $app['config']->set('settle.plans', [
            'PLN_basic' => ['name' => 'Basic', 'amount' => 9900, 'currency' => 'ZAR', 'interval' => 'monthly'],
            'PLN_plus' => ['name' => 'Plus', 'amount' => 19900, 'currency' => 'ZAR', 'interval' => 'monthly'],
        ]);
    }

    protected function defineRoutes($router): void
    {
        Settle::routes('billing', ['web', 'auth']);
    }
}
