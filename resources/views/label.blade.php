<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Etiketa {{ $order->code }}</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body style="padding:1.5rem">
<p class="no-print actions" style="margin-bottom:1rem">
    <button type="button" onclick="window.print()">Printo etiketën</button>
    <a class="button secondary" href="/porosite/{{ $order->id }}">Kthehu te porosia</a>
</p>
<main style="padding:0">
    @include('partials.label')
</main>
</body>
</html>
