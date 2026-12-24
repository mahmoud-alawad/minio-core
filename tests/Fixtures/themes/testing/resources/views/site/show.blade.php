@extends(config('cms.frontend.layout', 'site.layout'))

@section('title', $page->meta_title ?: $page->title)

@push('meta')
  @if ($page->meta_description)
    <meta name="description" content="{{ $page->meta_description }}">
  @endif

  @if ($page->meta_keywords)
    <meta name="keywords" content="{{ $page->meta_keywords }}">
  @endif

  <meta name="robots" content="{{ $page->robots }}">

  @if ($page->canonical_url)
    <link rel="canonical" href="{{ $page->canonical_url }}">
  @endif

  <meta property="og:type" content="article">
  <meta property="og:site_name" content="{{ config('app.name') }}">
  <meta property="og:title" content="{{ $page->meta_title ?: $page->title }}">
  @if ($page->meta_description)
    <meta property="og:description" content="{{ $page->meta_description }}">
  @endif
  <meta property="og:url" content="{{ $page->canonical_url ?: url()->current() }}">
  @if ($page->thumbnail)
    <meta property="og:image" content="{{ media_url($page->thumbnail) }}">
    <meta name="twitter:card" content="summary_large_image">
  @else
    <meta name="twitter:card" content="summary">
  @endif
  <meta name="twitter:title" content="{{ $page->meta_title ?: $page->title }}">
@endpush

@section('content')
  @if (!empty($isPreview))
    <div class="bg-amber-100 px-4 py-2 text-center text-sm text-amber-900">
      {{ __('pages.fields.preview_notice', ['status' => $page->status]) }}
    </div>
  @endif

  @if ($page->contentMode() === 'builder')
    {{-- Visual page builder output: full width, laid out by the page itself. --}}
    @php($builder = $page->builderContent())
    @if ($builder['css'] !== '')
      <style>{!! $builder['css'] !!}</style>
    @endif
    <div class="page-builder-content">{!! $builder['html'] !!}</div>
  @else
  <article class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">

    @if ($page->thumbnail)
      <img src="{{ media_url($page->thumbnail) }}"
        alt="{{ $page->title }}"
        class="mb-8 aspect-video w-full rounded-xl object-cover">
    @endif

    {{-- Hero (custom fields) --}}
    @if (
        $page->getField('show_hero', null, true) &&
            $page->hasFieldValue('hero_title'))
      <div class="mb-12 rounded-2xl bg-gray-900 px-8 py-12 text-white">
        @if ($page->getField('hero_image'))
          <img
            src="{{ media_url($page->getField('hero_image')) }}"
            alt="" class="mb-6 h-40 w-full rounded-lg object-cover">
        @endif

        <h1 class="text-3xl font-bold tracking-tight sm:text-4xl">
          {{ $page->getField('hero_title') }}
        </h1>

        @if ($page->getField('hero_subtitle'))
          <p class="mt-4 text-lg text-gray-300">
            {{ $page->getField('hero_subtitle') }}
          </p>
        @endif
      </div>
    @else
      <h1 class="text-3xl font-bold tracking-tight text-gray-900">
        {{ $page->title }}
      </h1>
    @endif

    {{-- Content: either a rich-text body or a list of blocks, chosen
             per-page in the admin content builder. --}}
    @if ($page->contentMode() === 'blocks')
      @foreach ($page->contentBlocks() as $block)
        @if ($block['type'] && view()->exists('blocks.' . $block['type']))
          @include('blocks.' . $block['type'], ['block' => $block])
        @elseif (config('app.debug'))
          <!-- Missing block view: resources/views/blocks/{{ $block['type'] }}.blade.php -->
        @endif
      @endforeach

    @endif

    {{-- Body (rich text, custom field demo) --}}
    @if ($page->getField('body'))
      <div
        class="rich-text-content mt-10 text-base leading-relaxed text-gray-800">
        {!! $page->getField('body') !!}
      </div>
    @endif

    {{-- Highlights (repeater) --}}
    @if ($highlights = $page->getField('highlights'))
      <div class="mt-12 grid gap-6 sm:grid-cols-2">
        @foreach ($highlights as $highlight)
          <div class="rounded-xl border border-gray-200 bg-white p-6 shadow-sm">
            @if (!empty($highlight['icon']))
              <img
                src="{{ media_url($highlight['icon']) }}"
                alt="" class="mb-4 h-10 w-10 rounded-lg object-cover">
            @endif

            <h3 class="text-lg font-semibold text-gray-900">
              {{ $highlight['title'] ?? '' }}
            </h3>

            @if (!empty($highlight['description']))
              <p class="mt-2 text-sm text-gray-600">
                {{ $highlight['description'] }}
              </p>
            @endif
          </div>
        @endforeach
      </div>
    @endif

    {{-- Gallery --}}
    @if ($gallery = $page->getField('gallery'))
      <div class="mt-12 grid grid-cols-2 gap-4 sm:grid-cols-3">
        @foreach ($gallery as $image)
          <img src="{{ media_url($image) }}"
            alt="" class="aspect-square w-full rounded-xl object-cover">
        @endforeach
      </div>
    @endif

    {{-- Tags --}}
    @if ($tags = $page->getField('tags'))
      <div class="mt-12 flex flex-wrap gap-2">
        @foreach ($tags as $tag)
          <span
            class="rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">
            {{ __("field_groups.page_default.tags.{$tag}") }}
          </span>
        @endforeach
      </div>
    @endif

  </article>
  @endif
@endsection
