@php
    $user = auth()->user();
    $current = request()->segment(1);
@endphp
<!DOCTYPE html>
<html lang="sq">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title }} | {{ config('app.name') }}</title>
    <link rel="icon" href="data:,">
    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body data-role="{{ $user->role->value }}" data-user="{{ $user->id }}">
<a class="skip-link" href="#permbajtja">Kalo te përmbajtja</a>
<div class="shell">
    <header class="sidebar no-print">
        <div class="sidebar-top">
            <a class="brand" href="/paneli">{{ config('app.name') }}</a>
            <button class="menu-toggle" type="button" aria-expanded="false" aria-controls="menyja">Menyja</button>
        </div>
        <div class="sidebar-content" id="menyja">
            <nav aria-label="Menyja kryesore">
                <ul>
                    @foreach (config('pages') as $page => [$label, $roles])
                        @if (in_array($user->role->value, $roles))
                            <li><a href="/{{ $page }}" @if ($current === $page) aria-current="page" @endif>{{ $label }}</a></li>
                        @endif
                    @endforeach
                </ul>
            </nav>
        </div>
        <div class="account sidebar-content">
            <strong>{{ $user->name }}</strong>
            <span>{{ $user->role->label() }}</span>
            <form method="post" action="/logout">
                @csrf
                <button type="submit" class="small">Dil</button>
            </form>
        </div>
    </header>
    <div>
        <main id="permbajtja">
            <div class="page-head">
                <h1>{{ $title }}</h1>
                <div class="actions">@yield('actions')</div>
            </div>
            @yield('content')
        </main>
        <footer class="site-footer no-print">{{ config('app.name') }}, projekt studentor {{ date('Y') }}</footer>
    </div>
</div>
@stack('scripts')
</body>
</html>
