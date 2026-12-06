<?php

namespace App\Support;

class ToolGuide
{
    private static array $catalogs = [];

    public static function for(string $slug, ?string $locale = null): ?array
    {
        $locale ??= app()->getLocale();

        if (! array_key_exists($locale, config('app.supported_locales'))) {
            return null;
        }

        $catalog = self::$catalogs[$locale] ??= json_decode(file_get_contents(lang_path($locale.'/tool-guides.json')), true, 512, JSON_THROW_ON_ERROR);
        $slug = ['pdf-merge' => 'merge-pdf', 'encrypt-pdf' => 'encrypt-decrypt-pdf'][$slug] ?? $slug;
        $tool = $catalog['tools'][$slug] ?? null;

        if ($tool === null) {
            return null;
        }

        $family = $catalog['families'][$tool['family']];

        return [
            'heading' => $catalog['heading'],
            'faq_heading' => $catalog['faq_heading'],
            'paragraphs' => [$tool['intro'], ...$family['paragraphs']],
            'faqs' => [$tool['faq'], ...$family['faqs']],
        ];
    }
}
