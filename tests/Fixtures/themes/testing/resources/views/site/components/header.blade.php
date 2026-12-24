@php
  $siteLocales = \Minio\Facades\Localization::getSupportedLocales();
  $currentSiteLocale = \Minio\Facades\Localization::getCurrentLocale();
  $currentPage =
      isset($page) && $page instanceof \Minio\Models\Page ? $page : null;
@endphp

<header class="border-b border-gray-100 bg-white">
  <div
    class="mx-auto flex max-w-6xl items-center justify-between gap-4 px-4 py-4 sm:px-6 lg:px-8">

    {{-- Brand --}}
    <a href="{{ \Minio\Facades\Localization::getLocalizedURL($currentSiteLocale) }}"
      class="text-lg font-bold tracking-tight text-gray-900">
      {{ config('app.name') }}
    </a>

    {{-- Navigation --}}
    <x-site.menu location="header" class="hidden items-center gap-6 sm:flex" />

    {{-- Language switcher --}}
    <div class="flex items-center gap-1">
      @foreach ($siteLocales as $siteLocale)
        <a href="{{ \Minio\Facades\Localization::getLocalizedURL($siteLocale, $currentPage) }}"
          title="{{ \Minio\Facades\Localization::label($siteLocale) }}"
          class="rounded-lg px-2.5 py-1.5 text-xs font-semibold uppercase transition
                        {{ $siteLocale === $currentSiteLocale ? 'bg-gray-900 text-white' : 'text-gray-500 hover:bg-gray-100' }}">
          {{ $siteLocale }}
        </a>
      @endforeach
    </div>

  </div>
</header>
