@extends(config('cms.frontend.layout', 'site.layout'))

@section('content')
  <div class="mx-auto max-w-4xl px-4 py-16 sm:px-6 lg:px-8">

    <h1 class="text-3xl font-bold tracking-tight text-gray-900">
      {{ config('app.name') }}
    </h1>

    <p class="mt-3 text-gray-600">
      {{ __('site.home.subtitle') }}
    </p>

    <div class="mt-10 grid gap-6 sm:grid-cols-2">

      {{--
                IMPORTANT: this loop variable must NOT be named $page.

                When Blade renders a child view that uses @extends, it
                passes every variable currently in scope to the parent
                layout (get_defined_vars()) — including whatever this loop
                variable was last set to. Since header/footer/layout treat
                a $page variable as"the single page currently being
                viewed" (used to build the language switcher and hreflang
                links), naming this variable $page would leak the last
                listed page into them and silently break the switcher on
                this very homepage.
            --}}
      @forelse ($pages as $listedPage)
        <a href="{{ \Minio\Facades\Localization::getLocalizedURL(\Minio\Facades\Localization::getCurrentLocale(), $listedPage) }}"
          class="block overflow-hidden rounded-xl border border-gray-200 shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">

          @if ($listedPage->thumbnail)
            <img
              src="{{ media_url($listedPage->thumbnail) }}"
              alt="{{ $listedPage->title }}"
              class="aspect-video w-full object-cover">
          @endif

          <div class="p-6">
            <h2 class="text-lg font-semibold text-gray-900">
              {{ $listedPage->title }}
            </h2>

            @if ($listedPage->description)
              <p class="mt-2 line-clamp-3 text-sm text-gray-600">
                {{ Str::limit(strip_tags($listedPage->description), 160) }}
              </p>
            @endif
          </div>
        </a>
      @empty
        <p class="text-sm text-gray-500">
          {{ __('site.home.empty') }}
        </p>
      @endforelse

    </div>

  </div>
@endsection
