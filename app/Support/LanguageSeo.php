<?php

namespace App\Support;

use App\Models\Blog;
use App\Models\Page;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class LanguageSeo
{
    public static function locales(?Model $record = null): array
    {
        $locales = array_keys(config('app.supported_locales'));

        if (! ($record instanceof Blog || $record instanceof Page)) {
            return $locales;
        }

        return array_values(array_filter($locales, fn (string $locale): bool => $locale === 'en'
            || ($record->hasTranslation('title', $locale) && $record->hasTranslation('content', $locale))
        ));
    }

    public static function indexable(Request $request, ?Model $record = null): bool
    {
        return ! LocalizedUrl::is($request, 'login', 'signup', 'forgot-password', 'home', 'pdf-to-word', 'pdf-to-word/*')
            && ! $request->filled('q')
            && in_array(app()->getLocale(), self::locales($record), true);
    }

    public static function description(Blog|Page $record): ?string
    {
        $attribute = $record instanceof Blog ? 'excerpt' : 'description';
        $locale = app()->getLocale();

        if ($locale === 'en' || $record->hasTranslation($attribute, $locale) || ! $record->hasTranslation('content', $locale)) {
            $summary = $record->localized($attribute);
            if (filled($summary)) {
                return $summary;
            }
        }

        return Str::limit(Str::squish(strip_tags($record->localized('content') ?? '')), 160);
    }

    public static function schema(?Model $record, string $title, string $description, string $canonical): ?array
    {
        if (! ($record instanceof Blog || $record instanceof Page)) {
            return null;
        }

        $schema = [
            '@context' => 'https://schema.org',
            '@type' => $record instanceof Blog ? 'BlogPosting' : 'WebPage',
            '@id' => $canonical.'#content',
            'url' => $canonical,
            'name' => $title,
            'description' => $description,
            'inLanguage' => config('app.supported_locales.'.app()->getLocale().'.language'),
        ];

        if ($record->updated_at) {
            $schema['dateModified'] = $record->updated_at->toIso8601String();
        }

        if ($record instanceof Blog) {
            $schema['headline'] = $record->localized('title');
            $schema['mainEntityOfPage'] = ['@type' => 'WebPage', '@id' => $canonical];
            if ($record->published_at) {
                $schema['datePublished'] = Carbon::parse($record->published_at)->toIso8601String();
            }
            if ($record->user) {
                $schema['author'] = ['@type' => 'Person', 'name' => $record->user->name];
            }
        }

        return $schema;
    }
}
