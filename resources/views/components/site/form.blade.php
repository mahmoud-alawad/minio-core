@props(['form'])

@php
  use Minio\Models\Form;

  $resolvedForm = $form instanceof Form
      ? $form
      : Form::where('key', $form)->first();

  $succeeded = $resolvedForm && session("forms.succeeded.{$resolvedForm->getKey()}", false);
@endphp

@if ($resolvedForm && $resolvedForm->isActive())
  <div {{ $attributes->merge(['class' => 'w-full']) }}>

    @if ($succeeded)
      <div role="status"
        class="rounded-lg border border-green-200 bg-green-50 px-4 py-3 text-sm font-medium text-green-700">
        {{ $resolvedForm->success_message ?: __('forms.public.success') }}
      </div>
    @else

      @if ($resolvedForm->description)
        <p class="mb-5 text-sm text-gray-600">{{ $resolvedForm->description }}</p>
      @endif

      <form method="POST" action="{{ route('forms.submit', ['form' => $resolvedForm->key]) }}"
        enctype="multipart/form-data" data-site-form>

        @csrf

        {{-- Honeypot: hidden to humans, irresistible to bots. --}}
        <div class="hidden" aria-hidden="true">
          <label for="{{ $resolvedForm->key }}_website">Website</label>
          <input type="text" name="website" id="{{ $resolvedForm->key }}_website"
            tabindex="-1" autocomplete="off">
        </div>

        <div class="grid grid-cols-12 gap-x-4 gap-y-5">

          @foreach ($resolvedForm->fieldRows as $field)
            @php
              $def = $field->definition();
              $name = $def['name'];

              $colSpan = match ($def['width']) {
                  25 => 'sm:col-span-3 lg:col-span-3 md:col-span-6',
                  33 => 'sm:col-span-4 lg:col-span-4 md:col-span-6',
                  50 => 'sm:col-span-6 lg:col-span-6 md:col-span-6',
                  75 => 'sm:col-span-9 lg:col-span-9 md:col-span-12',
                  default => 'sm:col-span-12',
              };

              $inputClasses = 'block w-full rounded-md border border-gray-300 bg-white px-3 py-2 text-sm text-gray-900 shadow-sm placeholder:text-gray-400 focus:border-gray-900 focus:outline-none focus:ring-2 focus:ring-gray-900/10';

              $errorMessage = $errors->first($name)
                  ?? ($field->type === 'checkbox' && ! empty($def['options'])
                      ? ($errors->first($name.'.0') ?: null)
                      : null);
              $hasError = $errorMessage !== null;
            @endphp

            @if ($field->type === 'hidden')
              <input type="hidden" name="{{ $name }}"
                value="{{ old($name) ?? $def['placeholder'] }}">
            @else
            <div class="col-span-12 {{ $colSpan }} {{ $def['class'] ?? '' }}"
              @if (! empty($def['conditions']))
                data-field-conditions="@js($def['conditions'])"
              @endif>

              @unless ($field->type === 'checkbox' && ! empty($def['options']))
                <label for="{{ $resolvedForm->key }}_{{ $name }}"
                  class="mb-1 block text-sm font-medium text-gray-900">
                  {{ $def['label'] }}
                  @if ($def['required'])
                    <span class="text-red-500" aria-hidden="true">*</span>
                  @endif
                </label>
              @endunless

              @if ($field->type === 'textarea')
                <textarea name="{{ $name }}" id="{{ $resolvedForm->key }}_{{ $name }}"
                  rows="4" {{ $def['required'] ? 'required' : '' }}
                  placeholder="{{ $def['placeholder'] }}"
                  class="{{ $inputClasses }} {{ $hasError ? '!border-red-400' : '' }}">{{ old($name) }}</textarea>

              @elseif ($field->type === 'select')
                <select name="{{ $name }}" id="{{ $resolvedForm->key }}_{{ $name }}"
                  {{ $def['required'] ? 'required' : '' }}
                  class="{{ $inputClasses }} {{ $hasError ? '!border-red-400' : '' }}">
                  <option value="">{{ $def['placeholder'] ?: __('forms.public.select') }}</option>
                  @foreach ($def['options'] as $value => $label)
                    <option value="{{ $value }}" @selected(old($name) == $value)>
                      {{ $label }}
                    </option>
                  @endforeach
                </select>

              @elseif ($field->type === 'radio')
                <div class="space-y-2">
                  @foreach ($def['options'] as $value => $label)
                    <label class="flex items-center gap-2 text-sm text-gray-900">
                      <input type="radio" name="{{ $name }}" value="{{ $value }}"
                        @checked(old($name) == $value)
                        class="size-4 border-gray-300 text-gray-900 focus:ring-gray-900/20"
                        {{ $def['required'] ? 'required' : '' }}>
                      {{ $label }}
                    </label>
                  @endforeach
                </div>

              @elseif ($field->type === 'checkbox' && $def['options'])
                <span class="mb-1 block text-sm font-medium text-gray-900">
                  {{ $def['label'] }}
                  @if ($def['required'])
                    <span class="text-red-500" aria-hidden="true">*</span>
                  @endif
                </span>
                <div class="space-y-2">
                  @foreach ($def['options'] as $value => $label)
                    <label class="flex items-center gap-2 text-sm text-gray-900">
                      <input type="checkbox" name="{{ $name }}[]" value="{{ $value }}"
                        @checked(in_array($value, old($name, []), true))
                        class="size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900/20">
                      {{ $label }}
                    </label>
                  @endforeach
                </div>

              @elseif ($field->type === 'checkbox' || $field->type === 'consent')
                <label class="flex items-start gap-2 text-sm text-gray-900">
                  <input type="checkbox" name="{{ $name }}" value="1"
                    @checked(old($name) == 1)
                    class="mt-0.5 size-4 rounded border-gray-300 text-gray-900 focus:ring-gray-900/20"
                    {{ $def['required'] ? 'required' : '' }}>
                  <span>
                    {{ $def['label'] }}
                  </span>
                </label>

              @elseif ($field->type === 'file')
                <input type="file" name="{{ $name }}" id="{{ $resolvedForm->key }}_{{ $name }}"
                  accept="{{ collect(config('cms.uploads.form_mimes', []))->map(fn ($ext) => '.' . $ext)->implode(',') }}"
                  {{ $def['required'] ? 'required' : '' }}
                  class="{{ $inputClasses }} {{ $hasError ? '!border-red-400' : '' }}">

              @else
                <input type="{{ in_array($field->type, ['number', 'email', 'url', 'tel', 'date'], true) ? $field->type : 'text' }}"
                  name="{{ $name }}" id="{{ $resolvedForm->key }}_{{ $name }}"
                  value="{{ old($name) }}" {{ $def['required'] ? 'required' : '' }}
                  placeholder="{{ $def['placeholder'] }}"
                  class="{{ $inputClasses }} {{ $hasError ? '!border-red-400' : '' }}">
              @endif

              @if ($field->type !== 'consent' && $def['description'])
                <p class="mt-1 text-xs text-gray-500">{{ $def['description'] }}</p>
              @endif

              @if ($hasError)
                <p class="mt-1 text-xs font-medium text-red-600">{{ $errorMessage }}</p>
              @endif

            </div>
            @endif
          @endforeach

          <div class="col-span-12 sm:col-span-12">
            <button type="submit"
              class="inline-flex h-11 items-center justify-center gap-2 rounded-md bg-gray-900 px-6 text-sm font-medium text-white shadow-sm transition hover:bg-gray-800 focus:outline-none focus:ring-2 focus:ring-gray-900/20 focus:ring-offset-2">
              {{ __('forms.public.submit') }}
            </button>
          </div>

        </div>

      </form>
    @endif

  </div>
@endif

{{-- Self-contained ACF-style conditional fields: evaluates each
   [data-field-conditions] wrapper when a watched field changes and toggles
   visibility (hidden + disabled so hidden inputs never validate or submit).
   Rendered after the form so the initial evaluation resolves cleanly; runs
   at most once per page. --}}
@if ($resolvedForm && $resolvedForm->isActive() && ! $succeeded)
  <script>
    (function () {
      if (window.__siteConditionsBound) {
        return
      }
      window.__siteConditionsBound = true

      const getSourceValue = (form, name) => {
        const checkboxGroup = form.querySelectorAll(
          `[name="${name}"][type="checkbox"]`,
        )
        if (checkboxGroup.length > 0) {
          const checked = []
          checkboxGroup.forEach((input) => {
            if (input.checked) {
              checked.push(input.value)
            }
          })

          // A lone checkbox behaves like a single value ("1"/"").
          return checkboxGroup.length === 1
            ? checked.join('')
            : checked
        }

        const checkboxArray = form.querySelectorAll(
          `[name="${name}[]"][type="checkbox"]`,
        )
        if (checkboxArray.length > 0) {
          const checked = []
          checkboxArray.forEach((input) => {
            if (input.checked) {
              checked.push(input.value)
            }
          })
          return checked
        }

        const radio = form.querySelector(`[name="${name}"][type="radio"]`)
        if (radio) {
          return form.querySelector(`[name="${name}"]:checked`)?.value ?? ''
        }

        return form.querySelector(`[name="${name}"]`)?.value ?? ''
      }

      const matchesRule = (value, operator, expected) => {
        switch (operator) {
          case '==':
            return Array.isArray(value)
              ? value.includes(expected)
              : value === expected
          case '!=':
            return Array.isArray(value)
              ? !value.includes(expected)
              : value !== expected
          case 'contains':
            return String(value ?? '').includes(String(expected ?? ''))
          case 'empty':
            return Array.isArray(value) ? value.length === 0 : !value
          case 'not_empty':
            return Array.isArray(value) ? value.length > 0 : Boolean(value)
          default:
            return true
        }
      }

      const evaluateWrapper = (wrapper, form) => {
        let conditions = []
        try {
          conditions = JSON.parse(
            wrapper.dataset.fieldConditions || '[]',
          )
        } catch {
          return
        }

        const visible = conditions.every((rule) =>
          matchesRule(
            getSourceValue(form, rule.field),
            rule.operator,
            rule.value,
          ),
        )

        wrapper.classList.toggle('hidden', !visible)
        wrapper
          .querySelectorAll('input, select, textarea')
          .forEach((input) => {
            input.disabled = !visible
          })
      }

      const evaluateForm = (form) => {
        form
          .querySelectorAll('[data-field-conditions]')
          .forEach((wrapper) => evaluateWrapper(wrapper, form))
      }

      const watch = (event) => {
        const form = event.target?.closest?.('[data-site-form]')
        if (form) {
          evaluateForm(form)
        }
      }

      document.addEventListener('input', watch, true)
      document.addEventListener('change', watch, true)

      document.querySelectorAll('[data-site-form]').forEach(evaluateForm)
    })()
  </script>
@endif