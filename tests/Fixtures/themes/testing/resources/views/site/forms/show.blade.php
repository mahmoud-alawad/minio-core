@extends(config('cms.frontend.layout', 'site.layout'))

@section('title', $form->title)

@push('meta')
  <meta name="robots" content="index,follow">
@endpush

@section('content')
  @unless (config('cms.modules.forms', true))
    @php abort(404); @endphp
  @endunless

  <article class="mx-auto max-w-3xl px-4 py-16 sm:px-6 lg:px-8">

    <header class="mb-8">
      <h1 class="text-3xl font-bold tracking-tight text-gray-900">
        {{ $form->title }}
      </h1>

      @if ($form->description)
        <p class="mt-3 text-base text-gray-600">
          {{ $form->description }}
        </p>
      @endif
    </header>

    <div class="rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
      <x-site.form :form="$form" />
    </div>

  </article>
@endsection