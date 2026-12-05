<?php

namespace Settle\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerifyWebhookSignature
{
    public function handle(Request $request, Closure $next): Response
    {
        $allowed = config('settle.webhook.allowed_ips', []);

        if ($allowed !== [] && ! in_array($request->ip(), $allowed, true)) {
            abort(403, 'Webhook source not allowed.');
        }

        $secret = (string) config('settle.secret');
        $signature = (string) $request->header('x-paystack-signature');

        if ($secret === '' || $signature === '') {
            abort(400, 'Missing webhook signature.');
        }

        $expected = hash_hmac('sha512', $request->getContent(), $secret);

        if (! hash_equals($expected, $signature)) {
            abort(400, 'Invalid webhook signature.');
        }

        return $next($request);
    }
}
