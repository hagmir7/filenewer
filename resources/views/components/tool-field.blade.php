@props(['name', 'label', 'type' => 'text', 'value' => null, 'options' => [], 'hint' => null])
@php($fieldClass = 'w-full min-w-0 rounded-lg border border-fn-text/10 bg-fn-surface px-3 py-2 text-base leading-5 text-fn-text focus:border-fn-blue/40 focus:outline-none disabled:opacity-50 sm:text-sm')
@if (in_array($type, ['choice', 'position'], true))
<fieldset class="min-w-0" data-field="{{ $name }}">
    <legend class="mb-2 text-sm font-semibold text-fn-text2">{{ __($label) }}</legend>
    <select name="{{ $name }}" id="api-{{ $name }}" class="hidden" tabindex="-1" aria-hidden="true" {{ $attributes }}>
        @foreach ($options as $option => $text)
            <option value="{{ $option }}" @selected((string) $option === (string) $value)>{{ __($text) }}</option>
        @endforeach
    </select>
    <div class="grid gap-2 {{ $type === 'position' || count($options) === 3 ? 'grid-cols-3' : 'grid-cols-2' }}" @if ($type === 'position') dir="ltr" @endif>
        @foreach ($options as $option => $text)
            <button type="button" data-option-for="{{ $name }}" data-option-value="{{ $option }}" aria-label="{{ __($text) }}" title="{{ __($text) }}" aria-pressed="{{ (string) $option === (string) $value ? 'true' : 'false' }}" class="flex min-w-0 items-center justify-center gap-2 rounded-lg border px-2 py-2 text-xs font-semibold transition-colors sm:text-sm {{ $type === 'position' && $option === 'tile' ? 'col-span-3' : '' }} {{ (string) $option === (string) $value ? 'border-fn-blue bg-fn-blue text-white' : 'border-fn-text/10 bg-fn-surface text-fn-text2' }}">
                @if ($type === 'position' && $option === 'center')
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="12" r="6" /><path d="M12 2v6m0 8v6M2 12h6m8 0h6" /></svg>
                @elseif ($type === 'position' && $option !== 'tile')
                    @php($angle = ['top-left' => -45, 'top-center' => 0, 'top-right' => 45, 'middle-left' => -90, 'middle-right' => 90, 'bottom-left' => -135, 'bottom-center' => 180, 'bottom-right' => 135][$option])
                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M12 20V4m-6 6 6-6 6 6" transform="rotate({{ $angle }} 12 12)" /></svg>
                @else
                    {{ __($text) }}
                @endif
            </button>
        @endforeach
    </div>
</fieldset>
@elseif ($type === 'checkbox')
<label class="flex min-h-10 min-w-0 cursor-pointer items-center gap-3" data-field="{{ $name }}">
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-semibold text-fn-text2">{{ __($label) }}</span>
        @if ($hint)
            <span class="mt-1 block text-xs leading-relaxed text-fn-text3">{{ __($hint) }}</span>
        @endif
    </span>
    <input type="checkbox" role="switch" name="{{ $name }}" id="api-{{ $name }}" value="true" @checked($value) class="peer sr-only" {{ $attributes }}>
    <span aria-hidden="true" class="relative h-5 w-9 shrink-0 rounded-full bg-fn-text/15 transition-colors peer-checked:bg-fn-blue peer-checked:[&>span]:translate-x-4 peer-focus-visible:ring-2 peer-focus-visible:ring-fn-blue peer-disabled:opacity-50 rtl:peer-checked:[&>span]:-translate-x-4">
        <span class="absolute start-0.5 top-0.5 h-4 w-4 rounded-full bg-white transition-transform"></span>
    </span>
</label>
@else
<label for="api-{{ $name }}" class="flex min-w-0 flex-col gap-2 text-sm" data-field="{{ $name }}">
    <span class="flex items-center justify-between gap-2 font-semibold text-fn-text2">
        <span>{{ __($label) }}</span>
        @if ($type === 'range')
            <output data-range-value="{{ $name }}" for="api-{{ $name }}" class="shrink-0 font-mono text-fn-blue-l">{{ $value }}</output>
        @endif
    </span>
    @if ($type === 'select')
        <select name="{{ $name }}" id="api-{{ $name }}" class="{{ $fieldClass }} h-10.5 sm:h-9.5" {{ $attributes }}>
            @foreach ($options as $option => $text)
                <option value="{{ $option }}" @selected((string) $option === (string) $value)>{{ __($text) }}</option>
            @endforeach
        </select>
    @elseif ($type === 'range')
        <input type="range" name="{{ $name }}" id="api-{{ $name }}" value="{{ $value }}" class="h-7 w-full cursor-pointer accent-fn-blue" {{ $attributes }}>
        <span class="flex justify-between text-xs text-fn-text3"><span>{{ $attributes->get('min') }}</span><span>{{ $attributes->get('max') }}</span></span>
    @elseif ($type === 'textarea')
        <textarea name="{{ $name }}" id="api-{{ $name }}" rows="3" class="{{ $fieldClass }} resize-y" {{ $attributes }}>{{ $value }}</textarea>
    @else
        <input type="{{ $type }}" name="{{ $name }}" id="api-{{ $name }}" value="{{ $value }}" class="{{ $fieldClass }} {{ $type === 'file' ? 'file:me-3 file:cursor-pointer file:rounded-lg file:border-0 file:bg-fn-blue file:px-3 file:py-1 file:text-sm file:font-semibold file:text-white' : 'h-10.5 sm:h-9.5' }}" {{ $attributes }}>
    @endif
    @if ($hint)
        <span class="text-xs leading-relaxed text-fn-text3">{{ __($hint) }}</span>
    @endif
</label>
@endif
