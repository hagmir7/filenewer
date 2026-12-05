<footer class="bg-fn-bg border-t border-white/[0.07] pt-14 pb-8" role="contentinfo">
    <div class="max-w-6xl mx-auto px-6">
        <div class="grid sm:grid-cols-2 lg:grid-cols-4 gap-12 mb-12">
            <!-- Brand -->
            <div class="lg:col-span-1">
                <a href="{{ \App\Support\LocalizedUrl::to('/') }}" class="flex items-center gap-2 font-bold text-lg tracking-tight text-fn-text mb-3">
                    <img src="/filenewer-logo.svg" alt="Filenewer" width="100" height="50"
                        class="h-[40px] w-auto md:h-[47px]">
                </a>
                <p class="text-fn-text3 text-sm leading-relaxed max-w-[220px]">{{ __('Smarter File Processing. Convert, generate, and manage your business files fast, free, and securely.') }}</p>
            </div>
            <div>
                <h3 class="text-fn-text3 text-sm font-semibold uppercase tracking-widest mb-4">{{ __('Product') }}</h3>
                <ul class="flex flex-col gap-2.5">
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/tools') }}" class="text-fn-text2 text-sm hover:text-fn-text transition-colors">
                            {{ __('All Tools') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/tools?category=pdf-tools') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">
                            {{ __('PDF Tools Online') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/tools?category=image-tools') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">
                            {{ __('Image Tools') }}
                        </a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/tools?category=document-generators') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">
                            {{ __('Document Generators') }}
                        </a>
                    </li>
                </ul>
            </div>

            <!-- Company -->
            <div>
                <h3 class="text-fn-text3 text-sm font-semibold uppercase tracking-widest mb-4">{{ __('Company') }}</h3>
                <ul class="flex flex-col gap-2.5">
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/pages/about-us') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">{{ __('About us') }}</a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/blog') }}" class="text-fn-text2 text-sm hover:text-fn-text transition-colors">{{ __('Blog') }}</a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/contact') }}" class="text-fn-text2 text-sm hover:text-fn-text transition-colors">{{ __('Contact us') }}</a>
                    </li>
                    <li>
                        <a href="/sitemap.xml"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">{{ __('Sitemap') }}</a>
                    </li>
                </ul>
            </div>

            <!-- Legal -->
            <div>
                <h3 class="text-fn-text3 text-sm font-semibold uppercase tracking-widest mb-4">{{ __('Legal') }}</h3>
                <ul class="flex flex-col gap-2.5">
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/pages/privacy-policy') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">{{ __('Privacy Policy') }}</a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/pages/terms-of-service') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">{{ __('Terms of Service') }}</a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/pages/gdpr-compliance-policy') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">GDPR</a>
                    </li>
                    <li>
                        <a href="{{ \App\Support\LocalizedUrl::to('/pages/security-policy') }}"
                            class="text-fn-text2 text-sm hover:text-fn-text transition-colors">{{ __('Security') }}</a>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Bottom bar -->
        <div class="pt-7 border-t border-white/[0.07] flex flex-col sm:flex-row items-center justify-between gap-3">
            <p class="text-fn-text3 text-sm md:text-sm">© {{ now()->year }} Filenewer. {{ __('All rights reserved.') }}</p>
            <ul class="flex items-center gap-5 list-none">
                <li>
                    <a href="{{ \App\Support\LocalizedUrl::to('/pages/privacy-policy') }}"
                        class="text-fn-text3 text-sm md:text-sm hover:text-fn-text2 transition-colors">{{ __('Privacy') }}</a>
                </li>
                <li>
                    <a href="{{ \App\Support\LocalizedUrl::to('/pages/terms-of-service') }}"
                        class="text-fn-text3 text-sm md:text-sm hover:text-fn-text2 transition-colors">{{ __('Terms') }}</a>
                </li>
                <li>
                    <a href="/sitemap.xml"
                        class="text-fn-text3 text-sm md:text-sm hover:text-fn-text2 transition-colors">{{ __('Sitemap') }}</a>
                </li>
                <li>
                    <a href="{{ \App\Support\LocalizedUrl::to('/contact') }}"
                        class="text-fn-text3 text-sm md:text-sm hover:text-fn-text2 transition-colors">{{ __('Contact') }}</a>
                </li>
            </ul>
        </div>
    </div>
</footer>
