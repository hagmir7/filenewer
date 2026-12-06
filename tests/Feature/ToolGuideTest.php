<?php

use App\Models\Category;
use App\Models\Tool;
use App\Support\LocalizedUrl;
use App\Support\ToolGuide;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('supplies complete native guides for every catalog tool', function (string $locale) {
    $english = json_decode(file_get_contents(lang_path('en/tool-guides.json')), true, flags: JSON_THROW_ON_ERROR);
    $catalog = json_decode(file_get_contents(lang_path($locale.'/tool-guides.json')), true, flags: JSON_THROW_ON_ERROR);

    expect(array_keys($catalog['tools']))->toBe(array_keys($english['tools']))
        ->and(array_keys($catalog['families']))->toBe(array_keys($english['families']));

    foreach ($catalog['tools'] as $slug => $entry) {
        $guide = ToolGuide::for($slug, $locale);
        expect($guide)->not->toBeNull()
            ->and($guide['paragraphs'])->toHaveCount(3)
            ->and($guide['faqs'])->toHaveCount(3);

        $texts = [$guide['heading'], $guide['faq_heading'], ...$guide['paragraphs']];
        foreach ($guide['faqs'] as $faq) {
            expect($faq)->toHaveCount(2);
            $texts = [...$texts, ...$faq];
        }
        foreach ($texts as $text) {
            expect($text)->toBeString()->not->toBe('')
                ->and(strip_tags($text))->toBe($text);
        }

        if ($locale === 'en') {
            $words = str_word_count(implode(' ', $texts));
            expect($words)->toBeGreaterThanOrEqual(300)->toBeLessThanOrEqual(500);
        } else {
            $source = ToolGuide::for($slug, 'en');
            foreach ($guide['paragraphs'] as $index => $paragraph) {
                expect($paragraph)->not->toBe($source['paragraphs'][$index]);
            }
            foreach ($guide['faqs'] as $index => [$question, $answer]) {
                expect($question)->not->toBe($source['faqs'][$index][0])
                    ->and($answer)->not->toBe($source['faqs'][$index][1]);
            }
        }
    }
})->with(['en', 'ar', 'fr', 'es', 'hi', 'zh_CN']);

it('covers every dedicated template and seeded tool including legacy aliases', function () {
    $slugs = [];
    foreach (glob(resource_path('views/tools/*.blade.php')) as $file) {
        $slug = basename($file, '.blade.php');
        if (! in_array($slug, ['index', 'show'], true)) {
            $slugs[] = $slug;
        }
    }

    preg_match_all("/\['[^']+', '([^']+)'/", file_get_contents(database_path('seeders/ToolSeeder.php')), $seeded);

    foreach (array_unique([...$slugs, ...$seeded[1]]) as $slug) {
        expect(ToolGuide::for($slug, 'en'))->not->toBeNull('Missing guide for '.$slug);
    }

    expect(ToolGuide::for('pdf-merge', 'ar'))->toBe(ToolGuide::for('merge-pdf', 'ar'))
        ->and(ToolGuide::for('encrypt-pdf', 'fr'))->toBe(ToolGuide::for('encrypt-decrypt-pdf', 'fr'))
        ->and(ToolGuide::for('unknown-tool', 'en'))->toBeNull()
        ->and(ToolGuide::for('merge-pdf', '../en'))->toBeNull();
});

it('renders native answers once on dedicated and generic pages while keeping authored content', function (string $locale) {
    $category = Category::create(['title' => 'Tools', 'slug' => 'tools']);

    foreach (['merge-pdf', 'base64-encoder', 'blur-image', 'resize-image', 'ai-text', 'pdf-merge', 'encrypt-pdf'] as $slug) {
        $tool = Tool::withoutEvents(fn () => Tool::create([
            'name' => 'Test tool', 'slug' => $slug, 'title' => 'Test tool', 'category_id' => $category->id,
            'body' => '<p>Original editorial content.</p>', 'body_translations' => [$locale => '<p>Saved editorial content '.$locale.'.</p>'],
            'description' => 'Test description', 'is_active' => true,
        ]));

        $response = $this->get(LocalizedUrl::to('/tools/'.$slug, $locale))->assertSuccessful();
        $guide = ToolGuide::for($slug, $locale);
        $response->assertSee('Saved editorial content '.$locale.'.')
            ->assertSee($guide['heading'])
            ->assertSee($guide['faq_heading']);

        foreach ($guide['paragraphs'] as $paragraph) {
            $response->assertSee($paragraph);
        }
        foreach ($guide['faqs'] as [$question, $answer]) {
            $response->assertSee($question)->assertSee($answer);
        }

        $html = $response->getContent();
        $document = new DOMDocument;
        $document->loadHTML($html, LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
        $xpath = new DOMXPath($document);
        expect(substr_count($html, 'id="tool-guide-heading"'))->toBe(1)
            ->and($xpath->query('//section[@aria-labelledby="tool-guide-heading"]//summary')->length)->toBe(3);
        $response->assertDontSee('near-perfect')->assertDontSee('TLS 1.3');
        expect($tool->fresh()->body)->toBe('<p>Original editorial content.</p>');
    }
})->with(['en', 'ar', 'fr', 'es', 'hi', 'zh_CN']);

it('does not attach PDF merger answers to an unknown tool', function () {
    $tool = new Tool(['slug' => 'custom-tool', 'body' => '<p>Custom content.</p>']);

    $html = view('components.tools-content', compact('tool'))->render();

    expect($html)->toContain('<p>Custom content.</p>')
        ->not->toContain('tool-guide-heading')
        ->not->toContain('Merging up to 20 PDFs');
});
