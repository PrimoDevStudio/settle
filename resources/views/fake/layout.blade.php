<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>@yield('title') (test mode)</title>
    <style>
        body { margin: 0; min-height: 100vh; display: grid; place-items: center; background: #eef0f3; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; color: #18181b; }
        .box { width: min(420px, calc(100vw - 2rem)); background: #fff; border-radius: 16px; box-shadow: 0 10px 40px rgba(24,24,27,.08); overflow: hidden; }
        .banner { background: #fef3c7; color: #78350f; font-size: .85rem; padding: .6rem 1.25rem; }
        .inner { padding: 1.5rem 1.5rem 1.75rem; }
        h1 { font-size: 1.15rem; margin: 0 0 .25rem; }
        .muted { color: #6b6b73; font-size: .93rem; margin: 0; }
        .amount { font-size: 2rem; font-weight: 700; letter-spacing: -.02em; margin: 1.25rem 0; }
        .card { border: 1px solid #e4e4e7; border-radius: 10px; padding: .8rem 1rem; font-size: .93rem; margin-bottom: 1.25rem; }
        .card b { font-variant-numeric: tabular-nums; letter-spacing: .04em; }
        button { width: 100%; border: 0; border-radius: 10px; padding: .8rem 1rem; font: inherit; font-weight: 600; cursor: pointer; }
        .pay { background: #18181b; color: #fff; }
        .decline { background: transparent; color: #b91c1c; margin-top: .5rem; }
        form { margin: 0; }
    </style>
</head>
<body>
    <div class="box">
        <p class="banner">Test mode. This is Settle's local stand-in for Paystack. No card is charged.</p>
        <div class="inner">@yield('body')</div>
    </div>
</body>
</html>
