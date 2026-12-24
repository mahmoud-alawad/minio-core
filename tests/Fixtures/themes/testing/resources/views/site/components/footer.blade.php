@php
  $footerLocale = \Minio\Facades\Localization::getCurrentLocale();
@endphp

<footer class="border-t border-gray-100 bg-gray-50">
  <div class="mx-auto max-w-6xl px-4 py-10 sm:px-6 lg:px-8">
    <div
      class="flex flex-col items-center justify-between gap-4 text-center sm:flex-row sm:text-left">

      <p class="text-sm text-gray-500">
        &copy; {{ now()->year }} {{ config('app.name') }}.
        {{ __('site.footer.rights') }}
      </p>

      <x-site.menu location="footer"
        class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2" />

    </div>
  </div>
</footer>
