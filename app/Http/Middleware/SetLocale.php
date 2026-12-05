<?php

namespace App\Http\Middleware;

use App\Support\LocalizedUrl;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $pathLocale = LocalizedUrl::localeFromPath($request->getPathInfo());
        $publicRead = ($request->isMethod('GET') || $request->isMethod('HEAD')) && LocalizedUrl::isPublicPath($request->getPathInfo());
        $locale = $pathLocale ?? ($publicRead ? 'en' : $request->session()->get('locale', 'en'));

        if ($publicRead && $request->query->has('lang')) {
            $legacyLocale = $request->query('lang');
            abort_unless(is_string($legacyLocale) && array_key_exists($legacyLocale, config('app.supported_locales')), 404);
            $locale = $pathLocale ?? $legacyLocale;
        }

        if (! is_string($locale) || ! array_key_exists($locale, config('app.supported_locales'))) {
            $locale = config('app.fallback_locale');
        }

        app()->setLocale($locale);
        if ($publicRead || $pathLocale !== null) {
            $request->session()->put('locale', $locale);
        }

        if ($publicRead) {
            $target = LocalizedUrl::to($request->getRequestUri(), $locale);
            if ($target !== $request->getRequestUri()) {
                return redirect()->to($target, 301);
            }
        }

        $response = $next($request);
        $response->headers->set('Content-Language', config('app.supported_locales.'.$locale.'.language'));

        if (! $publicRead) {
            $response->setVary('Cookie', false);
        }

        return $response;
    }
}
