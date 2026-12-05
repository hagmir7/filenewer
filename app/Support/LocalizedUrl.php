<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LocalizedUrl
{
    public static function to(string $path, ?string $locale = null): string
    {
        $locale ??= app()->getLocale();

        if (! array_key_exists($locale, config('app.supported_locales')) || ! str_starts_with($path, '/') || str_starts_with($path, '//') || preg_match('/[\\\\\x00-\x20\x7f]/', $path)) {
            throw new \InvalidArgumentException('A supported language and local path are required.');
        }

        $parts = parse_url($path);
        parse_str($parts['query'] ?? '', $query);
        unset($query['lang']);
        $path = self::withoutPrefix($parts['path'] ?? '/');
        $prefix = $locale === 'en' ? '' : '/'.config('app.supported_locales.'.$locale.'.language');
        $path = $prefix.($path === '/' && $prefix !== '' ? '' : $path);

        return $path.($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986))
            .(isset($parts['fragment']) ? '#'.$parts['fragment'] : '');
    }

    public static function localeFromPath(string $path): ?string
    {
        $segment = explode('/', trim($path, '/'))[0];

        foreach (config('app.supported_locales') as $locale => $language) {
            if ($segment === $language['language']) {
                return $locale;
            }
        }

        return null;
    }

    public static function withoutPrefix(string $path): string
    {
        if (self::localeFromPath($path) !== null) {
            $path = preg_replace('~^/[^/]+~', '', $path);
        }

        return '/'.trim($path, '/');
    }

    public static function is(Request $request, string ...$patterns): bool
    {
        $path = trim(self::withoutPrefix($request->getPathInfo()), '/');

        return Str::is($patterns, $path === '' ? '/' : $path);
    }

    public static function isPublicPath(string $path): bool
    {
        return (bool) preg_match('~^/(?:$|tools(?:/[^/]+)?$|blog(?:/[^/]+)?$|pages(?:/[^/]+)?$|contact$|login$|signup$|forgot-password$|logout$|home$)~', self::withoutPrefix($path));
    }

    public static function absolute(string $path, ?string $locale = null): string
    {
        return rtrim(config('app.url'), '/').self::to($path, $locale);
    }

    public static function canonical(Request $request, ?string $locale = null): string
    {
        $query = [];

        if (self::is($request, 'tools') && is_string($request->query('category')) && $request->query('category') !== '') {
            $query['category'] = $request->query('category');
        }

        $page = filter_var($request->query('page'), FILTER_VALIDATE_INT);
        if (self::is($request, 'blog') && $page !== false && $page > 1) {
            $query['page'] = $page;
        }

        $path = $request->getPathInfo();
        $path = $path === '/' ? '/' : rtrim($path, '/');

        return self::absolute($path.($query === [] ? '' : '?'.http_build_query($query, '', '&', PHP_QUERY_RFC3986)), $locale);
    }
}
