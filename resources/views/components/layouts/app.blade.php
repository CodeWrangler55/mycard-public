@props([
    'title' => 'mycard',
    'bodyClass' => null,
    'pollUrl' => null,
])

<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <title>{{ $title }}</title>
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link href="https://fonts.bunny.net/css?family=fraunces:400,500,600,700|manrope:400,500,600,700,800" rel="stylesheet" />
        @if (file_exists(public_path('build/manifest.json')) || file_exists(public_path('hot')))
            @vite(['resources/css/app.css', 'resources/js/app.js'])
        @endif
    </head>
    <body class="app-shell {{ $bodyClass ?? '' }}" @if($pollUrl) data-poll-url="{{ $pollUrl }}" @endif>
        <div class="page-frame">
            @if (session('mycard.authenticated'))
                <header class="site-masthead">
                    <div class="masthead-row">
                        <div>
                            <a href="{{ route('dashboard') }}" class="brand-mark">mycard</a>
                            <p class="topbar-copy">A private record of who you met, where you met them, and what you sent.</p>
                        </div>
                        <nav class="topnav">
                            <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Capture</a>
                            <a href="{{ route('review.index') }}" @class(['active' => request()->routeIs('review.*')])>Review</a>
                            <a href="{{ route('history.index') }}" @class(['active' => request()->routeIs('history.*')])>History</a>
                            <form method="POST" action="{{ route('logout') }}">
                                @csrf
                                <button type="submit" class="quiet-button">Log Out</button>
                            </form>
                        </nav>
                    </div>
                </header>
            @endif

            <main class="page-content">
                @if (session('status'))
                    <div class="flash">{{ session('status') }}</div>
                @endif

                {{ $slot }}
            </main>
        </div>
    </body>
</html>
