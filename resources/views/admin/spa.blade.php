<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}"
  dir="{{ $bootstrap['dir'] }}">

<head>
  <meta charset="utf-8">
  <meta name="viewport" content="width=device-width, initial-scale=1">
  <meta name="csrf-token" content="{{ csrf_token() }}">
  <meta name="robots" content="noindex">

  <title>{{ config('app.name') }} - Admin</title>

  <script>
    try {
      const theme = localStorage.getItem('minio.admin.theme');
      if (theme === 'dark' || (!theme && matchMedia('(prefers-color-scheme: dark)').matches)) {
        document.documentElement.setAttribute('data-theme', 'dark');
      }
    } catch (e) {}
  </script>

  {{-- The admin is built into the package (public/build) and published to
       public/vendor/minio, so it never depends on the host's Vite build. --}}
  @php
    $minioVite = (clone app(\Illuminate\Foundation\Vite::class))
        ->useHotFile(public_path('vendor/minio/hot'))
        ->useBuildDirectory('vendor/minio/build');
  @endphp
  {{ $minioVite->reactRefresh() }}
  {{ $minioVite(['resources/js/react/main.tsx']) }}
</head>

<body>
  <div id="minio-admin-root"></div>

  <script type="application/json" id="minio-admin-bootstrap">
    {!! json_encode($bootstrap, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}
  </script>

  <noscript>{{ __('admin.javascript_required') }}</noscript>
</body>

</html>
