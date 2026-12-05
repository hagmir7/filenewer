<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasContentTranslations
{
    public function hasTranslation(string $attribute, string $locale): bool
    {
        $type = static::TRANSLATABLE_CONTENT[$attribute] ?? throw new \InvalidArgumentException("{$attribute} is not translatable.");
        $translation = ($this->getAttribute($attribute.'_translations') ?? [])[$locale] ?? null;

        if ($type === 'tags') {
            return $this->normalizeTags($translation) !== [];
        }

        if (! is_string($translation)) {
            return false;
        }

        $text = html_entity_decode(strip_tags($translation), ENT_QUOTES | ENT_HTML5, 'UTF-8');

        return Str::squish($text) !== '' || ($type === 'rich' && (bool) preg_match('/<(img|video|audio|iframe|figure|table|hr)\b/i', $translation));
    }

    public function localized(string $attribute, ?string $locale = null): string|array|null
    {
        $type = static::TRANSLATABLE_CONTENT[$attribute] ?? throw new \InvalidArgumentException("{$attribute} is not translatable.");
        $locale ??= app()->getLocale();
        $translations = $this->getAttribute($attribute.'_translations') ?? [];

        foreach (array_unique([$locale, config('app.fallback_locale')]) as $language) {
            $translation = $translations[$language] ?? null;

            if ($this->hasTranslation($attribute, $language)) {
                return $type === 'tags' ? $this->normalizeTags($translation) : $translation;
            }
        }

        $original = $this->getAttribute($attribute);

        if ($type === 'tags') {
            return array_map(fn (string $tag): string => __($tag, [], $locale), $this->sourceTags());
        }

        if ($original === null || $type === 'rich') {
            return $original;
        }

        return __($attribute === 'description' ? Str::squish($original) : $original, [], $locale);
    }

    public function sourceTags(): array
    {
        return $this->normalizeTags($this->getAttribute('tags') ?? ($this->getAttributes()['tags'] ?? null));
    }

    private function normalizeTags(mixed $tags): array
    {
        if (is_string($tags)) {
            $tags = explode(',', $tags);
        }

        if (! is_array($tags)) {
            return [];
        }

        return array_values(array_filter(array_map(fn (mixed $tag): string => is_string($tag) ? trim($tag) : '', $tags), fn (string $tag): bool => $tag !== ''));
    }
}
