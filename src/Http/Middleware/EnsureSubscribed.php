<?php

namespace Settle\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Route middleware: 'settle.subscribed' or 'settle.subscribed:default,PLN_team'.
 */
class EnsureSubscribed
{
    public function handle(Request $request, Closure $next, string $type = 'default', ?string $plan = null): Response
    {
        if ($request->user()?->subscribed($type, $plan)) {
            return $next($request);
        }

        if ($request->expectsJson()) {
            abort(402, 'A subscription is required.');
        }

        return redirect()->route('settle.portal')
            ->with('settle.error', 'Choose a plan to continue.');
    }
}
