@php
$baseUrl = rtrim(config('app.url'), '/');
$language = config('app.supported_locales.'.app()->getLocale(), config('app.supported_locales.en'));

$seoLocales = \App\Support\LanguageSeo::locales($seoRecord ?? null);
$isIndexable = \App\Support\LanguageSeo::indexable(request(), $seoRecord ?? null);
$canonicalLocale = in_array(app()->getLocale(), $seoLocales, true) ? app()->getLocale() : 'en';
$canonical = $canonicalUrl ?? \App\Support\LocalizedUrl::canonical(request(), $canonicalLocale);

// Title: make sure the brand always appears
$pageTitle = __(Str::squish($title ?? 'Filenewer – Online File Tools & Converters'));
if (! Str::contains(Str::lower($pageTitle), 'filenewer')) {
$pageTitle .= ' | Filenewer';
}

$rawDescription = $description ?? 'Filenewer is your all-in-one platform for online file tools: convert, generate,
compress, and process business documents fast and securely. No install needed.';
// Strip tags, collapse newlines/spaces, cut at a word boundary
$pageDescription = Str::limit(__(Str::squish(strip_tags($rawDescription))), 160, '…', preserveWords:
true);

// Per-page overrides (pass via @extends('layouts.app', [...]) or from the controller)
$robots = $robots ?? ($isIndexable ? 'index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1' : 'noindex, follow');
$ogImage = $ogImage ?? ($baseUrl . '/filenewer-thumbnail.png');
$adsEnabled = $adsEnabled ?? true;

// Fill with your real profile URLs (X, GitHub, LinkedIn, Product Hunt...). Leave empty if none.
$sameAs = [
// 'https://x.com/yourhandle',
// 'https://github.com/yourhandle',
];

$homeSchema = null;
$contentSchema = $isIndexable ? \App\Support\LanguageSeo::schema($seoRecord ?? null, $pageTitle, $pageDescription, $canonical) : null;
if (\App\Support\LocalizedUrl::is(request(), '/')) {
$organization = [
'@type' => 'Organization',
'@id' => $baseUrl . '/#organization',
'name' => 'Filenewer',
'url' => $baseUrl . '/',
'logo' => [
'@type' => 'ImageObject',
'url' => $baseUrl . '/filenewer-logo.svg',
],
];
if (! empty($sameAs)) {
$organization['sameAs'] = array_values($sameAs);
}

$homeSchema = [
'@context' => 'https://schema.org',
'@graph' => [
[
'@type' => 'WebSite',
'@id' => $canonical . '#website',
'url' => $canonical,
'name' => 'Filenewer',
'alternateName' => ['Filenewer.com'],
'description' => $pageDescription,
'inLanguage' => $language['language'],
'publisher' => ['@id' => $baseUrl . '/#organization'],
],
$organization,
],
];
}
@endphp
<!DOCTYPE html>
<html lang="{{ $language['language'] }}" dir="{{ $language['direction'] }}" class="scroll-smooth">

<head>
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1.0" />
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}" />
    @if (! empty($tags))
    <meta name="keywords" content="{{ $tags }}" />
    @endif
    <link rel="canonical" href="{{ $canonical }}" />
    @if ($isIndexable)
    @foreach ($seoLocales as $seoLocale)
    <link rel="alternate" hreflang="{{ config('app.supported_locales.'.$seoLocale.'.language') }}" href="{{ \App\Support\LocalizedUrl::canonical(request(), $seoLocale) }}" />
    @endforeach
    <link rel="alternate" hreflang="x-default" href="{{ \App\Support\LocalizedUrl::canonical(request(), 'en') }}" />
    @endif
    <meta name="robots" content="{{ $robots }}" />
    <meta property="og:title" content="{{ $pageTitle }}" />
    <meta property="og:description" content="{{ $pageDescription }}" />
    <meta property="og:type" content="website" />
    <meta property="og:url" content="{{ $canonical }}" />
    <meta property="og:site_name" content="Filenewer" />
    <meta property="og:locale" content="{{ $language['regional'] }}" />
    @if ($isIndexable)
    @foreach ($seoLocales as $seoLocale)
    @if ($seoLocale !== app()->getLocale())
    <meta property="og:locale:alternate" content="{{ config('app.supported_locales.'.$seoLocale.'.regional') }}" />
    @endif
    @endforeach
    @endif
    <meta property="og:image" content="{{ $ogImage }}" />
    <meta name="twitter:card" content="summary_large_image" />
    <meta name="twitter:title" content="{{ $pageTitle }}" />
    <meta name="twitter:description" content="{{ $pageDescription }}" />
    <meta name="twitter:image" content="{{ $ogImage }}" />
    @if ($contentSchema)
    <script type="application/ld+json">{!! json_encode($contentSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) !!}</script>
    @endif
    @if ($homeSchema)
    <script type="application/ld+json">
        {!! json_encode($homeSchema, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP) !!}
    </script>
    @endif
    @stack('schema')
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @if ($adsEnabled)
    <script async src="https://pagead2.googlesyndication.com/pagead/js/adsbygoogle.js?client=ca-pub-5306320936731470"
        crossorigin="anonymous"></script>
    @endif
    <meta name="google-site-verification" content="Pyz_dZTtqYYTpgqR_U-mRi67lCHeqOvFSNgA-Pmztpk" />
    <link rel="preconnect" href="https://fonts.googleapis.com" />
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
    <link rel="preconnect" href="https://api.filenewer.com" />
    <link rel="icon" type="image/png" href="/favicon/favicon-96x96.png" sizes="96x96" />
    <link rel="icon" type="image/svg+xml" href="/favicon/favicon.svg" />
    <link rel="shortcut icon" href="/favicon/favicon.ico" />
    <link rel="apple-touch-icon" sizes="180x180" href="/favicon/apple-touch-icon.png" />
    <meta name="apple-mobile-web-app-title" content="Filenewer" />
    <meta name="theme-color" content="#0f1117" />
    <link
        href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,300;9..40,400;9..40,500;9..40,600;9..40,700&family=DM+Mono:wght@400;500&display=swap"
        rel="stylesheet" />
    @stack('scripts')
    @stack('styles')
    <script src="https://analytics.ahrefs.com/analytics.js" data-key="MVOHoGZmMjs1xCZHU4fAjg" async></script>
</head>

<body class="font-sans bg-fn-bg text-fn-text antialiased overflow-x-hidden">
    <x-nav />
    <main>@yield('content')</main>
    <x-footer />
    @stack('footer')
</body>

</html>
