<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Gjurmo dërgesën | {{ config('app.name') }}</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<header class="brand"><a href="/login"><img src="{{ asset('img/logo.png') }}" width="618" height="144" alt="{{ config('app.name') }}, kyçja"></a></header>
<main class="track-page">
    <h1>Gjurmo dërgesën</h1>
    <form class="track-form" id="track-form">
        <label class="visually-hidden" for="kodi">Kodi i dërgesës</label>
        <input id="kodi" name="kodi" value="{{ request('kodi') }}" placeholder="SP26000123" required autocomplete="off">
        <button type="submit">Gjurmo</button>
    </form>
    <section id="track-result" aria-live="polite"></section>
</main>
<script type="module" src="{{ asset('js/track.js') }}"></script>
</body>
</html>
