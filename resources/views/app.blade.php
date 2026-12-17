@php($site = str_starts_with($page['component'] ?? '', 'site/'))
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1">

        <style>
            html {
                background-color: oklch(1 0 0);
            }
        </style>

        <meta name="theme-color" content="#ffffff">
        <link rel="icon" href="{{ asset('brand/symbole.svg') }}" type="image/svg+xml">
        <link rel="apple-touch-icon" href="{{ asset('brand/symbole.png') }}">

        @if ($site && isset($page['props']['seo']))
            @php($seo = $page['props']['seo'])
            <meta name="description" content="{{ $seo['description'] }}">
            @if (! empty($seo['robots']))
                <meta name="robots" content="{{ $seo['robots'] }}">
            @endif
            <link rel="canonical" href="{{ $seo['canonical'] }}">
            @foreach ($seo['alternates'] as $langue => $url)
                <link rel="alternate" hreflang="{{ $langue }}" href="{{ $url }}">
            @endforeach
            @if ($seo['x_default'])
                <link rel="alternate" hreflang="x-default" href="{{ $seo['x_default'] }}">
            @endif
            <meta property="og:site_name" content="{{ config('app.name') }}">
            <meta property="og:title" content="{{ $seo['titre'] }}">
            <meta property="og:description" content="{{ $seo['description'] }}">
            <meta property="og:type" content="{{ $seo['type'] }}">
            <meta property="og:url" content="{{ $seo['canonical'] }}">
            <meta property="og:image" content="{{ $seo['image'] }}">
            <meta property="og:locale" content="{{ $seo['locale'] }}">
            <meta name="twitter:card" content="summary_large_image">
            @foreach ($seo['json_ld'] as $donnees)
                <script type="application/ld+json">{!! json_encode($donnees, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG) !!}</script>
            @endforeach
        @endif

        <script>window.__SOUS_DOSSIER__ = @js(request()->getBaseUrl());</script>

        @vite(['resources/css/app.css', 'resources/js/app.ts', "resources/js/pages/{$page['component']}.vue"])
        <x-inertia::head>
            <title>{{ $site ? ($page['props']['seo']['titre'] ?? config('app.name')) : config('app.name', 'Laravel') }}</title>
        </x-inertia::head>
    </head>
    <body class="font-sans antialiased">
        <x-inertia::app />
    </body>
</html>
