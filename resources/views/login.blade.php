<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kyçu | {{ config('app.name') }}</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="gate" style="padding:0">
    <section class="gate-track" aria-labelledby="gjurmo-titulli">
        <img src="{{ asset('img/logo.png') }}" width="618" height="144" alt="{{ config('app.name') }}">
        <h1 id="gjurmo-titulli">Ku është pakoja ime?</h1>
        <form class="track-form" action="/gjurmo">
            <label class="visually-hidden" for="kodi">Kodi i dërgesës</label>
            <input id="kodi" name="kodi" placeholder="SP26000123" required autocomplete="off">
            <button type="submit">Gjurmo</button>
        </form>
    </section>
    <section class="gate-form" aria-labelledby="hyrja-titulli">
        <h2 id="hyrja-titulli" style="font-size:1.9rem">Kyçu në {{ config('app.name') }}</h2>
        <form method="post" action="/login">
            @csrf
            <div class="field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" value="{{ old('email') }}" required autocomplete="username"
                       @error('email') aria-invalid="true" aria-describedby="email-error" @enderror>
                @error('email')<p class="error" id="email-error" role="alert">{{ $message }}</p>@enderror
            </div>
            <div class="field">
                <label for="password">Fjalëkalimi</label>
                <input id="password" name="password" type="password" required autocomplete="current-password">
                @error('password')<p class="error" role="alert">{{ $message }}</p>@enderror
            </div>
            <button type="submit">Kyçu</button>
        </form>
    </section>
</main>
</body>
</html>
