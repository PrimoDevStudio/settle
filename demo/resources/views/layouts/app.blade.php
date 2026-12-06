<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? 'Plotline' }}</title>
    <link rel="stylesheet" href="/demo.css">
</head>
<body>
    <header class="top">
        <div class="top-inner">
            <a class="logo" href="{{ route('home') }}"><span></span>Plotline</a>
            <nav class="nav">
                <a href="{{ route('home') }}" @class(['on' => request()->routeIs('home')])>Pricing</a>
                <a href="{{ route('boards') }}" @class(['on' => request()->routeIs('boards')])>Boards</a>
                <a href="{{ route('settle.portal') }}" @class(['on' => request()->routeIs('settle.*')])>Billing</a>
            </nav>
            <div class="who">
                @auth
                    <span>{{ auth()->user()->name }}</span>
                    <form method="POST" action="{{ route('logout') }}">@csrf<button class="linkish" type="submit">Log out</button></form>
                @else
                    <a href="{{ route('login') }}">Log in</a>
                @endauth
            </div>
        </div>
    </header>

    <main class="wrap">
        @if (request()->routeIs('settle.portal'))
            <h1 class="page-title">Billing</h1>
        @endif

        @yield('content')

        @if (request()->routeIs('settle.portal') && config('settle.fake'))
            <section class="tools">
                <h2>Demo controls</h2>
                <p>Payments here run against Settle's fake Paystack, so you can skip ahead in time. Each button sends the same signed webhook Paystack would.</p>
                <form method="POST" action="{{ route('demo.simulate', 'renewal') }}">@csrf<button type="submit">Renew now</button></form>
                <form method="POST" action="{{ route('demo.simulate', 'failed') }}">@csrf<button type="submit">Fail the next renewal</button></form>
                <form method="POST" action="{{ route('demo.simulate', 'not-renew') }}">@csrf<button type="submit">Customer turns off renewal</button></form>
            </section>
        @endif
    </main>
</body>
</html>
