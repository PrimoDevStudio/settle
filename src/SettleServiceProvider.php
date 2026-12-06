<?php

namespace Settle;

use Illuminate\Routing\Router;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\ServiceProvider;
use Settle\Console\FakeEventCommand;
use Settle\Console\SyncPlansCommand;
use Settle\Http\Middleware\EnsureSubscribed;
use Settle\Testing\FakePaystack;

class SettleServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/settle.php', 'settle');

        $this->app->singleton(Paystack::class, function ($app) {
            if ($app['config']->get('settle.fake')) {
                return $app->make(FakePaystack::class);
            }

            return new Paystack(
                (string) $app['config']->get('settle.secret'),
                (string) $app['config']->get('settle.base_url'),
            );
        });

        $this->app->singleton(FakePaystack::class);
        $this->app->singleton(Plans::class);
    }

    public function boot(): void
    {
        if (config('settle.fake') && ! config('settle.secret')) {
            // Webhooks are still signed and verified in fake mode.
            config(['settle.secret' => 'sk_test_settle_fake']);
        }

        $this->loadRoutesFrom(__DIR__.'/../routes/webhook.php');

        if (config('settle.fake')) {
            $this->loadRoutesFrom(__DIR__.'/../routes/fake.php');
        }

        $this->loadViewsFrom(__DIR__.'/../resources/views', 'settle');
        if (is_dir($published = resource_path('views/vendor/settle/components'))) {
            Blade::anonymousComponentPath($published, 'settle');
        }

        Blade::anonymousComponentPath(__DIR__.'/../resources/views/components', 'settle');

        $this->app->make(Router::class)->aliasMiddleware('settle.subscribed', EnsureSubscribed::class);

        if ($this->app->runningInConsole()) {
            $this->loadMigrationsFrom(__DIR__.'/../database/migrations');

            $this->publishes([
                __DIR__.'/../config/settle.php' => config_path('settle.php'),
            ], 'settle-config');

            $this->publishes([
                __DIR__.'/../database/migrations' => database_path('migrations'),
            ], 'settle-migrations');

            $this->publishes([
                __DIR__.'/../resources/views' => resource_path('views/vendor/settle'),
            ], 'settle-views');

            $this->commands([SyncPlansCommand::class, FakeEventCommand::class]);
        }
    }
}
