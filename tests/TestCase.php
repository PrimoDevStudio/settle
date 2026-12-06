<?php

namespace Settle\Tests;

use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Orchestra\Testbench\TestCase as Orchestra;
use Settle\SettleServiceProvider;
use Settle\Tests\Fixtures\User;

abstract class TestCase extends Orchestra
{
    public const SECRET = 'sk_test_settle_suite';

    protected function getPackageProviders($app): array
    {
        return [SettleServiceProvider::class];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:'.base64_encode(str_repeat('s', 32)));
        $app['config']->set('database.default', 'testing');
        $app['config']->set('settle.secret', self::SECRET);
        $app['config']->set('settle.model', User::class);
    }

    protected function defineDatabaseMigrations(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamps();
        });

        $this->loadMigrationsFrom(__DIR__.'/../database/migrations');
    }

    protected function user(array $attributes = []): User
    {
        return User::create($attributes + ['name' => 'Ada Okafor', 'email' => 'ada@example.com']);
    }

    protected function fixture(string $name, array $overrides = []): array
    {
        $payload = json_decode(file_get_contents(__DIR__.'/Fixtures/'.$name.'.json'), true);

        return array_replace_recursive($payload, $overrides);
    }

    protected function postWebhook(array $payload, ?string $secret = null)
    {
        $body = json_encode($payload);

        return $this->call('POST', '/paystack/webhook', [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_X_PAYSTACK_SIGNATURE' => hash_hmac('sha512', $body, $secret ?? self::SECRET),
        ], $body);
    }
}
