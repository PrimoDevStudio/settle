<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Billing</title>
    <style>
        body { margin: 0; background: #f6f6f8; font-family: ui-sans-serif, system-ui, -apple-system, "Segoe UI", sans-serif; }
        main { max-width: 860px; margin: 0 auto; padding: 3rem 1.25rem 4rem; }
        h1 { font-size: 1.6rem; letter-spacing: -.02em; margin: 0 0 1.75rem; }
    </style>
</head>
<body>
    <main>
        <h1>Billing</h1>
        @include('settle::partials-portal')
    </main>
</body>
</html>
