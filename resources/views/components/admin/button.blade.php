@props([
    'variant' => 'primary',
    'size' => 'md',
    'href' => null,
    'icon' => null,
    'iconPosition' => null,
    'type' => null,
    'disabled' => false,
])

@php
  // Flat Payload CMS colors, matching the tokens in resources/js/react/styles/admin.css.
  $primaryBtn = 'bg-[#2f2f2f] hover:bg-[#3c3c3c] text-white border border-[#2f2f2f]';
  $dangerBtn = 'bg-[#da4b48] hover:bg-[#da4b48]/90 text-white border border-[#da4b48]';

$variants = [
    'primary' => $primaryBtn,
    // Statamic default button: white-to-gray-50 vertical gradient.
    'secondary' =>
        'bg-linear-to-b from-white to-gray-50 hover:to-gray-100 hover:bg-gray-50 text-gray-900 border border-gray-300 shadow-ui-sm',
    'danger' => $dangerBtn,
    'danger-soft' =>
        'bg-linear-to-b from-white to-gray-50 text-red-600 shadow-ui-sm border border-red-200 hover:to-red-50',
    'ghost' => 'bg-transparent hover:bg-gray-400/10 text-gray-900',
    'ghost-danger' => 'bg-transparent text-red-600 hover:bg-red-50',
    'soft' => 'bg-gray-100 text-gray-700 hover:bg-gray-200',
    'filled' => 'bg-gray-950/5 hover:bg-gray-950/10 hover:text-gray-900',
    'subtle' =>
        'bg-transparent hover:bg-gray-400/10 text-gray-500 hover:text-gray-700',
    'white' =>
        'bg-white/90 text-gray-800 shadow-ui-sm backdrop-blur-sm hover:bg-white',
    'white-danger' =>
        'bg-red-500/90 text-white shadow-ui-sm backdrop-blur-sm hover:bg-red-500',
    'table-action' => 'text-xs font-medium text-gray-600 hover:text-gray-900',
];

$sizes = [
    'lg' => 'gap-2 px-6 h-12 text-base rounded-lg',
    'md' => 'gap-2 px-4 h-10 text-sm rounded-lg',
    'sm' => 'gap-2 px-3 h-8 text-[0.8125rem] leading-tight rounded-lg',
    'xs' => 'gap-1.5 px-2 h-6 text-xs rounded-md',
    'xs-icon' => 'p-1.5 text-xs',
    'sm-icon' => 'p-2 text-sm',
    'md-icon' => 'p-2.5 text-sm',
];

$sizeClasses = $sizes[$size] ?? $sizes['md'];

if ($icon) {
    $sizeClasses = trim(preg_replace('/\bgap-[0-9.]+/', '', $sizeClasses)) . ' gap-2';
}

$layout =
    'relative inline-flex items-center justify-center whitespace-nowrap shrink-0 font-medium antialiased no-underline focus:outline-none focus-visible:ring-2 focus-visible:ring-neutral-900/25 focus-visible:ring-offset-1 focus-visible:ring-offset-white ' .
    $sizeClasses;

$classes =
    $layout .
    ' ' .
    ($variants[$variant] ?? $variants['primary']) .
    ' transition disabled:opacity-50 disabled:cursor-not-allowed';

if ($disabled) {
    // Keep the same size/padding as the enabled sibling buttons so a
    // disabled (or active page) control isn't visibly smaller or tilted.
      $classes =
          $layout .
          ' ' .
          match ($variant) {
              'primary' => $primaryBtn . ' opacity-60',
              default
                  => 'bg-linear-to-b from-white to-gray-50 border border-gray-200 text-gray-400',
          };
}

$iconPosition =
    $iconPosition ??
    (in_array($icon, ['arrow-left', 'arrow-back', 'chevron-left', 'chevron-double-left'])
        ? 'left'
        : 'right');
@endphp

@if ($href && !$disabled)
  <a href="{{ $href }}" {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon && $iconPosition === 'left')
      <x-admin.icon :name="$icon" />
    @endif
    {{ $slot }}
    @if ($icon && $iconPosition === 'right')
      <x-admin.icon :name="$icon" />
    @endif
  </a>
@elseif ($disabled)
  <span aria-disabled="true" {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon && $iconPosition === 'left')
      <x-admin.icon :name="$icon" />
    @endif
    {{ $slot }}
    @if ($icon && $iconPosition === 'right')
      <x-admin.icon :name="$icon" />
    @endif
  </span>
@else
  <button
    @if (!$attributes->has('type')) type="{{ $type ?? 'button' }}" @endif
    {{ $attributes->merge(['class' => $classes]) }}>
    @if ($icon && $iconPosition === 'left')
      <x-admin.icon :name="$icon" />
    @endif
    {{ $slot }}
    @if ($icon && $iconPosition === 'right')
      <x-admin.icon :name="$icon" />
    @endif
  </button>
@endif
