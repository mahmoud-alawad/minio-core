<!DOCTYPE html>
<html
  lang="{{ str_replace('_', '-', \Minio\Facades\Localization::getCurrentLocale()) }}"
  dir="{{ \Minio\Facades\Localization::direction() }}">

<head>
  <meta charset="UTF-8">

  <meta name="viewport" content="width=device-width, initial-scale=1.0">

  <title>
    @hasSection('title')
      @yield('title') - {{ config('app.name') }}
    @else
      {{ config('app.name') }}
    @endif
  </title>

  {{-- hreflang alternates for SEO: one per supported locale, plus a
         x-default pointing at the default locale. If the current view set
         a $page, the alternates resolve to that page's translated slug in
         each locale instead of just the homepage. --}}
  @php
    $hreflangAlternates = \Minio\Facades\Localization::alternates(
        isset($page) ? $page : null,
    );
  @endphp

  @foreach ($hreflangAlternates as $hreflangLocale => $hreflangUrl)
    <link rel="alternate" hreflang="{{ $hreflangLocale }}"
      href="{{ $hreflangUrl }}">
  @endforeach

  <link rel="alternate" hreflang="x-default"
    href="{{ $hreflangAlternates[\Minio\Facades\Localization::getDefaultLocale()] ?? url('/') }}">

  {{-- Per-page SEO tags (description, keywords, robots, canonical, ...)
         are pushed onto the "meta" stack by individual views. --}}
  @stack('meta')

  {{-- The host's assets are loaded only when they exist and were built (or
       the dev server runs), so a fresh install renders instead of failing. --}}
  @php
    $siteVite = app(\Illuminate\Foundation\Vite::class);
    $siteViteIsAvailable = $siteVite->isRunningHot()
        || file_exists(public_path('build/manifest.json'));
    $siteViteEntries = $siteViteIsAvailable
        ? array_values(array_filter(
            app(\Minio\Themes\ThemeManager::class)->viteEntries(),
            fn (string $entry): bool => file_exists(base_path($entry)),
        ))
        : [];
  @endphp

  @if ($siteViteEntries !== [])
    @vite($siteViteEntries)
  @endif
</head>

<body class="flex min-h-screen flex-col bg-white text-gray-900 antialiased">

  @include('site.components.header')

  <main class="flex-1">
    {{ $slot ?? '' }}

    @yield('content')
  </main>

  @include('site.components.footer')

</body>

</html>
