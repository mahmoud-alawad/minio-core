@props(['location' => 'header'])

@php
  $menu = \Minio\Models\Menu::where('location', $location)->first();
  $currentLocale = \Minio\Facades\Localization::getCurrentLocale();
@endphp

@if ($menu)
  @php
    $items = $menu->rootItems()->where('is_active', true)->get();
  @endphp

  @if ($items->isNotEmpty())
    <nav {{ $attributes }}>
      @foreach ($items as $item)
        @php
          $url = $item->resolvedUrl($currentLocale);
          $label = $item->resolvedLabel($currentLocale);
          $children = $item->children->where('is_active', true);
          $hasChildren = $children->isNotEmpty();
        @endphp

        @if ($hasChildren)
          <div class="relative group" data-dropdown>
            <button type="button"
              class="inline-flex items-center gap-1 text-sm font-medium text-gray-600 transition hover:text-gray-900">
              {{ $label }}
              <svg
                class="h-3.5 w-3.5 transition-transform group-hover:rotate-180"
                fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round"
                  stroke-width="2" d="M19 9l-7 7-7-7" />
              </svg>
            </button>
            <div
              class="invisible absolute left-0 top-full z-50 mt-1 min-w-[200px] rounded-lg border border-gray-200 bg-white py-1 opacity-0 shadow-lg transition group-hover:visible group-hover:opacity-100">
              @foreach ($children as $child)
                <a href="{{ $child->resolvedUrl($currentLocale) }}"
                  target="{{ $child->target }}"
                  class="block px-4 py-2 text-sm text-gray-700 hover:bg-gray-50">
                  {{ $child->resolvedLabel($currentLocale) }}
                </a>
              @endforeach
            </div>
          </div>
        @else
          <a href="{{ $url }}" target="{{ $item->target }}"
            class="text-sm font-medium text-gray-600 transition hover:text-gray-900">
            {{ $label }}
          </a>
        @endif
      @endforeach
    </nav>
  @endif
@endif
