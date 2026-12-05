<?php

use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Models\Page;
use App\Models\User;
use App\Support\LocalizedUrl;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

function pageTranslationFixtures(): array
{
    return [
        ['en', 'About us', 'Learn about Filenewer.', '<h2>About Filenewer</h2><p>Our story.</p>'],
        ['ar', 'من نحن', 'تعرّف على Filenewer.', '<h2>عن Filenewer</h2><p>قصتنا.</p>'],
        ['fr', 'À propos', 'Découvrez Filenewer.', '<h2>À propos de Filenewer</h2><p>Notre histoire.</p>'],
        ['es', 'Quiénes somos', 'Conoce Filenewer.', '<h2>Acerca de Filenewer</h2><p>Nuestra historia.</p>'],
        ['hi', 'हमारे बारे में', 'Filenewer के बारे में जानें।', '<h2>Filenewer के बारे में</h2><p>हमारी कहानी।</p>'],
        ['zh_CN', '关于我们', '了解 Filenewer。', '<h2>关于 Filenewer</h2><p>我们的故事。</p>'],
    ];
}

it('translates page listings metadata content and supporting controls', function (string $locale, string $title, string $description, string $content) {
    $page = Page::create([
        'title' => 'About us', 'description' => 'Learn about Filenewer.',
        'content' => '<h2>About Filenewer</h2><p>Our story.</p>', 'is_published' => true,
        'title_translations' => $locale === 'en' ? [] : [$locale => $title],
        'description_translations' => $locale === 'en' ? [] : [$locale => $description],
        'content_translations' => $locale === 'en' ? [] : [$locale => $content],
    ]);
    $intro = 'Browse all Filenewer pages: guides, policies and resources about our online file conversion and processing tools.';
    $this->get(LocalizedUrl::to('/pages', $locale))->assertSuccessful()
        ->assertSee('<title>'.e(__('All Pages | Filenewer', [], $locale)).'</title>', false)
        ->assertSee(__($intro, [], $locale))
        ->assertSee($title)
        ->assertSee($description);

    $detail = $this->get(LocalizedUrl::to('/pages/'.$page->slug, $locale))->assertSuccessful()
        ->assertSee($title)->assertSee($description)->assertSee($content, false);
    $catalog = json_decode(file_get_contents(lang_path($locale.'.json')), true, flags: JSON_THROW_ON_ERROR);
    foreach (['Convert any PDF to editable Word. Preserves all formatting, tables, and fonts.', 'Convert your first PDF to Word right now', 'Featured Tool', 'No account needed · Results in under 10 seconds · 100% free', 'Open PDF to Word Converter', 'Try It Free', 'Try for Free →'] as $key) {
        expect(array_key_exists($key, $catalog))->toBeTrue();
        $detail->assertSee(__($key, [], $locale));
        if ($locale !== 'en') {
            expect($catalog[$key])->not->toBe($key);
        }
    }
    if ($locale !== 'en') {
        $detail->assertDontSee('Our story.');
        expect(__($intro, [], $locale))->not->toBe($intro);
        expect(__('All Pages | Filenewer', [], $locale))->not->toBe('All Pages | Filenewer');
    }
    expect($page->fresh()->content)->toBe('<h2>About Filenewer</h2><p>Our story.</p>');
})->with(pageTranslationFixtures());

it('creates a page with rich content in all supported languages through admin', function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->create());
    $translations = ['title_translations' => [], 'description_translations' => [], 'content_translations' => []];
    foreach (pageTranslationFixtures() as [$locale, $title, $description, $content]) {
        if ($locale === 'en') {
            continue;
        }
        $translations['title_translations'][$locale] = $title;
        $translations['description_translations'][$locale] = $description;
        $translations['content_translations'][$locale] = $content;
    }

    Livewire::test(CreatePage::class)->fillForm([
        'title' => 'About us', 'description' => 'Learn about Filenewer.',
        'content' => '<h2>About Filenewer</h2><p>Our story.</p>', 'is_published' => true,
        ...$translations,
    ])->call('create')->assertHasNoFormErrors();

    $page = Page::where('title', 'About us')->firstOrFail();
    foreach (pageTranslationFixtures() as [$locale, $title, $description, $content]) {
        expect($page->localized('title', $locale))->toBe($title)
            ->and($page->localized('description', $locale))->toBe($description)
            ->and($page->localized('content', $locale))->toBe($content);
    }
    expect($page->title)->toBe('About us');
});
