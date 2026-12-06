@php($localizedBody = $tool->localizedBody())
@if ($localizedBody)
<section class="pb-4 sm:pb-6">
    <article class="rich-body py-4">
        {!! $localizedBody !!}
    </article>
</section>
@endif
@php($guide = \App\Support\ToolGuide::for($tool->slug))
@if ($guide)
<section class="py-10 sm:py-16 border-t border-fn-text/7 bg-fn-surface" aria-labelledby="tool-guide-heading">
    <div class="max-w-3xl mx-auto px-4 sm:px-6 text-start">
        <h2 id="tool-guide-heading" class="text-2xl font-bold tracking-tight mb-6">{{ $guide['heading'] }}</h2>
        <div class="space-y-4 text-fn-text2 text-sm sm:text-base leading-relaxed break-words">
            @foreach ($guide['paragraphs'] as $paragraph)
                <p>{{ $paragraph }}</p>
            @endforeach
        </div>
        <h2 class="text-2xl font-bold tracking-tight mt-10 mb-6">{{ $guide['faq_heading'] }}</h2>
        <div class="space-y-3">
            @foreach ($guide['faqs'] as [$question, $answer])
                <details class="group border border-fn-text/10 rounded-xl">
                    <summary class="cursor-pointer p-4 sm:p-5 font-semibold text-sm focus-visible:outline-2 focus-visible:outline-fn-blue">{{ $question }}</summary>
                    <p class="px-4 pb-4 sm:px-5 sm:pb-5 text-fn-text2 text-sm leading-relaxed break-words">{{ $answer }}</p>
                </details>
            @endforeach
        </div>
    </div>
</section>
@endif
