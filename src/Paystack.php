<?php

namespace Settle;

use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Settle\Exceptions\PaystackException;

/**
 * Thin client for the parts of the Paystack API Settle uses.
 */
class Paystack
{
    public function __construct(
        protected string $secret,
        protected string $baseUrl = 'https://api.paystack.co',
    ) {}

    public function initializeTransaction(array $payload): array
    {
        return $this->post('/transaction/initialize', $payload);
    }

    public function verifyTransaction(string $reference): array
    {
        return $this->get('/transaction/verify/'.rawurlencode($reference));
    }

    public function chargeAuthorization(array $payload): array
    {
        return $this->post('/transaction/charge_authorization', $payload);
    }

    public function createCustomer(array $payload): array
    {
        return $this->post('/customer', $payload);
    }

    public function createSubscription(array $payload): array
    {
        return $this->post('/subscription', $payload);
    }

    public function fetchSubscription(string $code): array
    {
        return $this->get('/subscription/'.rawurlencode($code));
    }

    public function disableSubscription(string $code, string $token): array
    {
        return $this->post('/subscription/disable', ['code' => $code, 'token' => $token]);
    }

    public function enableSubscription(string $code, string $token): array
    {
        return $this->post('/subscription/enable', ['code' => $code, 'token' => $token]);
    }

    public function manageSubscriptionLink(string $code): string
    {
        return $this->get('/subscription/'.rawurlencode($code).'/manage/link')['link'];
    }

    public function plans(): array
    {
        return $this->get('/plan', ['perPage' => 100]);
    }

    public function refund(string $transaction, ?int $amount = null): array
    {
        return $this->post('/refund', array_filter([
            'transaction' => $transaction,
            'amount' => $amount,
        ], fn ($v) => $v !== null));
    }

    protected function get(string $path, array $query = []): array
    {
        return $this->unwrap($this->request()->get($path, $query), $path);
    }

    protected function post(string $path, array $payload): array
    {
        return $this->unwrap($this->request()->post($path, $payload), $path);
    }

    protected function request(): PendingRequest
    {
        if ($this->secret === '') {
            throw new PaystackException('PAYSTACK_SECRET_KEY is not set.');
        }

        return Http::baseUrl($this->baseUrl)
            ->withToken($this->secret)
            ->acceptJson()
            ->asJson()
            ->timeout(20)
            ->retry(2, 250, fn ($e) => $e instanceof ConnectionException, throw: false);
    }

    protected function unwrap(Response $response, string $path): array
    {
        $body = $response->json() ?? [];

        if ($response->failed() || ($body['status'] ?? false) !== true) {
            throw new PaystackException(
                sprintf('Paystack %s failed: %s', $path, $body['message'] ?? $response->status()),
                $response->status(),
                $body,
            );
        }

        return $body['data'] ?? [];
    }
}
