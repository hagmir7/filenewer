@extends('layouts.base')
@pushOnce('scripts', 'tool-ld-json')
    <x-ld-json :tool="$tool" />
@endPushOnce
@section('content')
<x-tool-hero :tool="$tool" />
<section class="pb-10 sm:pb-16">
    <div class="max-w-5xl mx-auto px-3 sm:px-6">
        <form method="post" action="https://api.filenewer.com/api/tools/contract-generator" data-contract-tool data-api-url="https://api.filenewer.com/api/tools/contract-generator" class="overflow-hidden rounded-2xl border border-fn-text/8 bg-fn-surface shadow-2xl">
            <x-api-tool-steps :contract="true" />
            <div class="p-4 sm:p-6 lg:p-10">
                <div data-api-editor class="space-y-5 sm:space-y-6">
                    <div class="grid gap-3 rounded-xl border border-fn-text/8 bg-fn-surface2 p-4 sm:grid-cols-3">
                        <x-tool-field name="contract_type" label="Contract type" type="select" value="service" :options="['service'=>'Service agreement','freelance'=>'Freelance agreement','rental'=>'Rental agreement','employment'=>'Employment agreement','nda'=>'Non-disclosure agreement','sales'=>'Sales agreement']" required />
                        <x-tool-field name="language" label="Document language" type="select" :value="in_array(app()->getLocale(), ['en','fr','ar'], true) ? app()->getLocale() : 'en'" :options="['en'=>'English','fr'=>'French','ar'=>'Arabic']" required />
                        <x-tool-field name="output_format" label="Output format" type="select" value="pdf" :options="['pdf'=>'PDF','docx'=>'DOCX']" required />
                    </div>
                    <p class="text-xs leading-relaxed text-fn-text3">{{ __('Contract documents are available in English, French and Arabic. The form follows your site language.') }}</p>
                    <div class="grid gap-4 sm:grid-cols-2">
                        @foreach (['party_a' => 'First party', 'party_b' => 'Second party'] as $party => $label)
                            <fieldset class="min-w-0 space-y-3 rounded-xl border border-fn-text/8 bg-fn-surface2 p-4">
                                <legend class="px-2 font-semibold">{{ __($label) }}</legend>
                                <x-tool-field :name="$party.'_name'" label="Full name or organization" maxlength="200" required autocomplete="off" />
                                <x-tool-field :name="$party.'_address'" label="Address" type="textarea" maxlength="1000" required autocomplete="off" />
                                <x-tool-field :name="$party.'_id'" label="Identification reference (optional)" maxlength="100" autocomplete="off" />
                            </fieldset>
                        @endforeach
                    </div>
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-tool-field name="start_date" label="Start date" type="date" required />
                        <x-tool-field name="end_date" label="End date (optional)" type="date" />
                        <div class="sm:col-span-2"><x-tool-field name="duration" label="Duration description (optional)" maxlength="500" /></div>
                    </div>
                    <x-tool-field name="subject" label="Scope and subject" type="textarea" maxlength="4000" required />
                    <fieldset class="space-y-4 border-t border-fn-text/10 pt-5">
                        <legend class="pe-3 font-semibold">{{ __('Payment') }}</legend>
                        <p class="text-xs leading-relaxed text-fn-text3">{{ __('Payment details are required except for non-disclosure agreements. If you enter an amount or currency, provide both.') }}</p>
                        <div class="grid gap-3 sm:grid-cols-2">
                            <x-tool-field name="amount" label="Amount" inputmode="decimal" pattern="[0-9]{1,12}(\.[0-9]{1,2})?" maxlength="15" required hint="Use a nonnegative amount with a decimal point and up to two decimal places." />
                            <x-tool-field name="currency" label="Currency code" pattern="[A-Z]{3}" maxlength="3" required dir="ltr" hint="Three uppercase letters, for example MAD, EUR or USD." />
                        </div>
                        <x-tool-field name="payment_terms" label="Payment terms" type="textarea" maxlength="2000" required />
                    </fieldset>
                    <x-tool-field name="termination" label="Termination terms" type="textarea" maxlength="2000" required />
                    <div class="grid gap-3 sm:grid-cols-2">
                        <x-tool-field name="governing_law" label="Governing law" type="textarea" maxlength="1000" required />
                        <x-tool-field name="jurisdiction" label="Jurisdiction" type="textarea" maxlength="1000" required />
                    </div>
                    <x-tool-field name="custom_clauses" label="Additional clauses (optional)" type="textarea" maxlength="24000" hint="One clause per line, up to 20 clauses and 2,000 characters per clause." />
                    <p class="rounded-xl border border-fn-amber/20 bg-fn-amber/5 p-4 text-sm leading-relaxed text-fn-text2">{{ __('This template is for informational purposes and does not replace legal advice.') }}</p>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <button type="submit" data-api-submit class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-fn-blue px-6 py-3.5 text-sm font-bold text-white transition-colors hover:bg-fn-blue-l disabled:opacity-50 sm:text-base">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m13 7 5 5-5 5M6 7l5 5-5 5" /></svg>
                            {{ __('Generate contract') }}
                        </button>
                        <button type="reset" class="min-h-11 rounded-xl border border-fn-text/10 bg-fn-surface2 px-6 py-3 text-sm font-semibold text-fn-text2 transition-colors hover:text-fn-text">{{ __('Reset') }}</button>
                    </div>
                </div>
                <x-api-tool-result :contract="true" />
            </div>
            <x-api-tool-messages />
        </form>
    </div>
</section>
<x-tools-content :tool="$tool" />
<x-tools-section />
@endsection
