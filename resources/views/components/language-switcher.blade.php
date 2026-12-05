@php($currentLanguage = config('app.supported_locales.'.app()->getLocale()))
<details class="relative group">
    <summary aria-label="{{ __('Language') }}"
        class="flex cursor-pointer list-none items-center gap-2 rounded-lg border border-white/10 bg-fn-surface px-3 py-2 text-sm text-fn-text focus-visible:outline-2 focus-visible:outline-fn-blue">
        <span lang="{{ $currentLanguage['language'] }}" dir="{{ $currentLanguage['direction'] }}">{{ $currentLanguage['name'] }}</span>
        <svg class="h-3 w-3 transition-transform group-open:rotate-180" viewBox="0 0 12 12" fill="none" stroke="currentColor" aria-hidden="true"><path d="m3 4.5 3 3 3-3" /></svg>
    </summary>
    <ul class="absolute end-0 top-full z-50 mt-2 min-w-40 rounded-xl border border-white/10 bg-fn-surface p-1 shadow-xl">
        @foreach (config('app.supported_locales') as $code => $language)
        <li>
            <a href="{{ \App\Support\LocalizedUrl::to(request()->getRequestUri(), $code) }}"
                lang="{{ $language['language'] }}" dir="{{ $language['direction'] }}"
                @if (app()->getLocale() === $code) aria-current="true" @endif
                class="block rounded-lg px-3 py-2 text-sm text-fn-text hover:bg-fn-surface2 focus-visible:outline-2 focus-visible:outline-fn-blue">
                {{ $language['name'] }}
            </a>
        </li>
        @endforeach
    </ul>
</details>
