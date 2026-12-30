<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" class="tw:h-full tw:bg-gray-100">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <title>{{ $meta->title }}</title>
        <meta name="description" content="{{ $meta->description }}">
        <link rel="canonical" href="{{ $meta->canonicalUrl }}">
        @unless($meta->isIndexed && app()->isProduction())
            <meta name="robots" content="noindex">
        @endunless

        <!-- Link previews. A wide image of 1200x630 needs the card "summary_large_image". -->
        <meta property="og:type" content="website">
        <meta property="og:site_name" content="{{ config('app.name') }}">
        <meta property="og:title" content="{{ $meta->title }}">
        <meta property="og:description" content="{{ $meta->description }}">
        <meta property="og:url" content="{{ $meta->shareUrl ?? $meta->canonicalUrl }}">
        <meta property="og:image" content="{{ rtrim(config('app.url'), '/') }}/android-chrome-512x512.png">
        <meta name="twitter:card" content="summary">

        @if($meta->structuredData)
            <script type="application/ld+json">@json($meta->structuredData)</script>
        @endif

        <link rel="icon" type="image/png" href="/android-chrome-192x192.png">
        <link rel="apple-touch-icon" href="/apple-touch-icon.png">
        <link rel="manifest" href="/site.webmanifest">

        <!-- Fonts -->
        <link rel="preconnect" href="https://fonts.bunny.net">
        <link rel="stylesheet" href="https://fonts.bunny.net/css2?family=Nunito:wght@400;600;700&display=swap">

        @auth
            <script>
                window.Auth = {{ Js::from(auth()->user()->info()) }}
            </script>
        @endauth
        @vite(['ui/app.js', 'ui/styles/app.css'])
    </head>
    <body class="tw:font-sans tw:antialiased">
        <div id="app"></div>
    </body>
</html>
