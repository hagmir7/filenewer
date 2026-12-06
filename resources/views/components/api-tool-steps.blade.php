@props(['contract' => false])
<ol class="grid grid-cols-3 items-start gap-2 border-b border-fn-text/7 bg-fn-surface2 px-3 py-4 sm:flex sm:items-center sm:justify-center sm:gap-0 sm:px-8 sm:py-5" aria-label="{{ __('Progress') }}">
    @foreach ([1 => $contract ? 'Contract details' : 'Upload', 2 => 'Processing', 3 => 'Download'] as $number => $label)
        <li data-api-step="{{ $number }}" @if ($number === 1) aria-current="step" @endif class="flex min-w-0 flex-col items-center gap-1.5 sm:flex-row sm:gap-2">
            <span data-step-dot class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full border-2 text-xs font-bold transition-colors {{ $number === 1 ? 'border-fn-blue bg-fn-blue text-white' : 'border-fn-text/20 bg-fn-surface text-fn-text3' }}">{{ $number }}</span>
            <span data-step-label class="text-center text-xs font-semibold sm:whitespace-nowrap sm:text-sm {{ $number === 1 ? 'text-fn-text' : 'text-fn-text3' }}">{{ __($label) }}</span>
        </li>
        @if ($number !== 3)
            <li aria-hidden="true" class="mx-2 hidden h-px w-8 bg-fn-text/10 sm:block lg:w-12"></li>
        @endif
    @endforeach
</ol>
