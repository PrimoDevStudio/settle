<?php

namespace Settle;

use Illuminate\Support\ServiceProvider;
use Settle\Console\SyncPlansCommand;

class SettleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/settle.php', 'settle');

        $this->app->singleton(Paystack::class, fn ($app) => new Paystack(
            (string) $app['config']->get('settle.secret'),
            (string) $app['config']->get('settle.base_url'),
        ));
    }

    public function boot(): void
    {
        $this->loadRoutesFrom(__DIR__.'/../routes/webhook.php');

        if ($this->app->runningInConsole()) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

            $this->publishes([
                __DIR__.'/../config/settle.php' => config_path('settle.php'),
            ], 'settle-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'settle-migrations');

            $this->commands([SyncPlansCommand::class]);
        }
    }
}
