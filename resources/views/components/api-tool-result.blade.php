@props(['contract' => false])
<p data-api-error role="alert" class="hidden mt-5 whitespace-pre-line break-words rounded-xl border border-fn-red/25 bg-fn-red/8 p-4 text-sm leading-relaxed text-fn-red"></p>
<div data-api-status class="hidden rounded-2xl border border-fn-text/8 bg-fn-surface2 px-4 py-10 text-center sm:p-12" role="status" aria-live="polite">
    <div aria-hidden="true" class="mx-auto mb-5 h-12 w-12 animate-spin rounded-full border-4 border-fn-blue/15 border-t-fn-blue"></div>
    <p data-status-text class="text-base font-semibold sm:text-lg"></p>
</div>
<button type="reset" data-api-cancel class="hidden mx-auto mt-4 min-h-11 rounded-xl border border-fn-text/10 bg-fn-surface2 px-6 py-2.5 text-sm font-semibold text-fn-text2 hover:text-fn-text">{{ __('Cancel') }}</button>
<div data-api-result class="hidden text-center" role="status" aria-live="polite">
    <div class="mx-auto mb-5 flex h-16 w-16 items-center justify-center rounded-full border border-fn-green/25 bg-fn-green/10 text-fn-green">
        <svg width="30" height="30" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m5 12 4 4L19 6" /></svg>
    </div>
    <h2 class="mb-2 text-xl font-bold tracking-tight sm:text-2xl">{{ __('Your file is ready') }}</h2>
    <p class="mb-6 text-sm text-fn-text3">{{ __('Download your file below.') }}</p>
    <div class="mb-6 flex items-center gap-3 rounded-xl border border-fn-text/8 bg-fn-surface2 p-4 text-start sm:p-5">
        <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-fn-green/20 bg-fn-green/10 text-fn-green">
            <svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8Z" /><path d="M14 2v6h6M8 13h8M8 17h5" /></svg>
        </div>
        <p data-result-name class="min-w-0 break-all text-sm font-semibold" dir="auto"></p>
    </div>
    <img data-result-preview class="hidden mx-auto mb-6 max-h-80 max-w-full rounded-xl border border-fn-text/8 object-contain sm:max-h-96" alt="{{ __('Processed image preview') }}">
    <a data-result-download class="inline-flex min-h-12 w-full items-center justify-center gap-2 rounded-xl bg-fn-green px-6 py-3.5 text-sm font-bold text-white transition-colors hover:bg-fn-green/90 sm:w-auto sm:min-w-64 sm:text-base" download>
        <svg width="19" height="19" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3" /></svg>
        {{ __('Download') }}
    </a>
    <div class="mt-4">
        <button type="reset" class="inline-flex min-h-11 w-full items-center justify-center gap-2 rounded-xl border border-fn-text/10 bg-fn-surface2 px-5 py-2.5 text-sm font-semibold text-fn-text2 transition-colors hover:text-fn-text sm:w-auto">
            <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 11a9 9 0 1 1 2.4 7M3 4v7h7" /></svg>
            {{ $contract ? __('Create another contract') : __('Process another image') }}
        </button>
    </div>
</div>
