<?php

use App\Models\Blog;
use App\Models\Category;
use App\Models\Page;
use App\Models\Tool;
use App\Models\User;
use App\Support\LocalizedUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
    config(['app.url' => 'https://www.filenewer.test']);
});

function seoAlternates(string $html): array
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $links = (new DOMXPath($document))->query('//head/link[@rel="alternate"]');
    $alternates = [];
    foreach ($links as $link) {
        $alternates[$link->getAttribute('hreflang')] = $link->getAttribute('href');
    }

    return $alternates;
}

function seoCanonical(string $html): string
{
    $document = new DOMDocument;
    $document->loadHTML($html, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);
    expect($xpath->query('//head/link[@rel="canonical"]'))->toHaveCount(1);

    return $xpath->evaluate('string(//head/link[@rel="canonical"]/@href)');
}

it('resolves every advertised alternate to an indexable self canonical page', function (string $path) {
    $category = Category::create(['title' => 'PDF Tools', 'slug' => 'pdf-tools']);
    Tool::create(['name' => 'PDF to Word', 'category_id' => $category->id, 'is_active' => true]);
    $first = $this->withSession(['locale' => 'ar'])->get($path)->assertSuccessful();
    $alternates = seoAlternates($first->getContent());
    expect($alternates)->toHaveCount(7);

    foreach ($alternates as $language => $url) {
        $parts = parse_url($url);
        $target = $parts['path'].(isset($parts['query']) ? '?'.$parts['query'] : '');
        $response = $this->withSession(['locale' => 'hi'])->get($target)
            ->assertSuccessful()
            ->assertDontSee('content="noindex, follow"', false);

        expect(seoCanonical($response->getContent()))->toBe($url)
            ->and(seoAlternates($response->getContent()))->toBe($alternates);
    }
})->with(['/fr', '/fr/tools', '/fr/tools?category=pdf-tools', '/fr/tools/pdf-to-word', '/fr/blog?page=2']);

it('keeps language menu links separate from hreflang annotations on fallback pages', function () {
    $page = Page::create(['title' => 'English page', 'content' => '<p>Original English body.</p>', 'is_published' => true]);
    $response = $this->get(LocalizedUrl::to('/pages/'.$page->slug, 'fr'))->assertSuccessful();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
    $xpath = new DOMXPath($document);

    expect($xpath->query('//*[@hreflang]'))->toHaveCount(0)
        ->and($xpath->query('//details//a[@lang]'))->toHaveCount(6)
        ->and(seoCanonical($response->getContent()))->toBe(LocalizedUrl::absolute('/pages/'.$page->slug, 'en'));
});

it('serves stable language URLs with reciprocal canonicals and hreflang', function (string $locale) {
    $response = $this->withSession(['locale' => $locale === 'fr' ? 'ar' : 'fr'])
        ->get(LocalizedUrl::to('/tools', $locale).'?utm_source=test')
        ->assertSuccessful()
        ->assertHeader('Content-Language', config('app.supported_locales.'.$locale.'.language'))
        ->assertSessionHas('locale', $locale)
        ->assertSee('lang="'.config('app.supported_locales.'.$locale.'.language').'"', false)
        ->assertSee('<link rel="canonical" href="'.LocalizedUrl::absolute('/tools', $locale).'"', false)
        ->assertSee('property="og:url" content="'.LocalizedUrl::absolute('/tools', $locale).'"', false);

    $alternates = seoAlternates($response->getContent());
    expect($alternates)->toHaveCount(7);
    foreach (config('app.supported_locales') as $code => $language) {
        expect($alternates[$language['language']])->toBe(LocalizedUrl::absolute('/tools', $code));
    }
    expect($alternates['x-default'])->toBe('https://www.filenewer.test/tools');
})->with(['en', 'ar', 'fr', 'es', 'hi', 'zh_CN']);

it('preserves category and pagination canonicals while excluding search and account pages from indexing', function () {
    Category::create(['title' => 'PDF Tools', 'slug' => 'pdf-tools']);
    $this->get('/fr/tools?category=pdf-tools&utm_source=test')->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://www.filenewer.test/fr/tools?category=pdf-tools"', false);
    $this->get('/es/blog?page=2')->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://www.filenewer.test/es/blog?page=2"', false);
    $this->get('/es/blog?page=1')->assertSuccessful()
        ->assertSee('<link rel="canonical" href="https://www.filenewer.test/es/blog"', false);

    foreach (['/fr/tools?q=invoice', '/ar/login', '/es/signup', '/hi/forgot-password'] as $path) {
        $response = $this->get($path)->assertSuccessful()
            ->assertSee('<meta name="robots" content="noindex, follow"', false);
        expect(seoAlternates($response->getContent()))->toBe([]);
    }
});

it('advertises article translations only when title and main content are available', function (string $model) {
    $record = $model::create([
        'title' => 'Original article', 'content' => '<p>Original English article.</p>',
        'description' => 'Original English summary.', 'excerpt' => 'Original English summary.',
        'user_id' => User::factory()->create()->id, 'is_published' => true,
        'published_at' => '2026-11-15 12:00:00',
        'title_translations' => ['fr' => 'Article français', 'ar' => 'عنوان عربي'],
        'content_translations' => ['fr' => '<p>Un article intégralement traduit.</p>', 'ar' => '<p>&nbsp;<br></p>'],
    ]);
    $path = ($record instanceof Blog ? '/blog/' : '/pages/').$record->slug;
    $response = $this->get(LocalizedUrl::to($path, 'fr'))->assertSuccessful()
        ->assertSee('content="Un article intégralement traduit."', false)
        ->assertSee('"inLanguage":"fr"', false)
        ->assertSee('"@type":"'.($record instanceof Blog ? 'BlogPosting' : 'WebPage').'"', false);
    expect(array_keys(seoAlternates($response->getContent())))->toBe(['en', 'fr', 'x-default']);
    $fallback = $this->get(LocalizedUrl::to($path, 'ar'))->assertSuccessful()
        ->assertSee('content="noindex, follow"', false)
        ->assertSee('<link rel="canonical" href="'.e(LocalizedUrl::absolute($path, 'en')).'"', false);
    expect(seoAlternates($fallback->getContent()))->toBe([]);
})->with([[Blog::class], [Page::class]]);

it('includes canonical language variants and reciprocal alternates in the sitemap', function () {
    $category = Category::create(['title' => 'PDF Tools', 'slug' => 'pdf-tools']);
    $tool = Tool::create(['name' => 'PDF to Word', 'title' => 'PDF to Word', 'category_id' => $category->id, 'is_active' => true]);
    Tool::create(['name' => 'Disabled tool', 'category_id' => $category->id, 'is_active' => false]);
    $page = Page::create([
        'title' => 'About us', 'content' => '<p>English body.</p>', 'is_published' => true,
        'title_translations' => ['fr' => 'À propos'], 'content_translations' => ['fr' => '<p>Contenu français.</p>'],
    ]);
    Page::create(['title' => 'Draft page', 'content' => 'Draft', 'is_published' => false]);
    $blog = Blog::create([
        'title' => 'English only blog', 'content' => '<p>English body.</p>', 'is_published' => true,
        'user_id' => User::factory()->create()->id,
    ]);

    $response = $this->get('/sitemap.xml')->assertSuccessful();
    $document = new DOMDocument;
    expect($document->loadXML($response->getContent(), LIBXML_NONET))->toBeTrue();
    $xpath = new DOMXPath($document);
    $xpath->registerNamespace('s', 'http://www.sitemaps.org/schemas/sitemap/0.9');
    $xpath->registerNamespace('x', 'http://www.w3.org/1999/xhtml');
    $urls = array_map(fn ($node): string => $node->textContent, iterator_to_array($xpath->query('//s:url/s:loc')));

    foreach (array_keys(config('app.supported_locales')) as $locale) {
        expect($urls)->toContain(LocalizedUrl::absolute('/tools/'.$tool->slug, $locale))
            ->toContain(LocalizedUrl::absolute('/tools?category=pdf-tools', $locale));
    }
    expect($urls)->toContain(LocalizedUrl::absolute('/pages/'.$page->slug, 'fr'))
        ->not->toContain(LocalizedUrl::absolute('/pages/'.$page->slug, 'ar'))
        ->not->toContain(LocalizedUrl::absolute('/blog/'.$blog->slug, 'fr'));
    expect(implode(' ', $urls))->not->toContain('disabled-tool')->not->toContain('draft-page');

    $entries = $xpath->query('//s:url');
    foreach ($entries as $entry) {
        $url = $xpath->evaluate('string(s:loc)', $entry);
        $alternateUrls = array_map(fn ($node): string => $node->getAttribute('href'), iterator_to_array($xpath->query('x:link', $entry)));
        expect($alternateUrls)->toContain($url);
    }
});

it('keeps language in navigation search and structured tool URLs', function () {
    $category = Category::create(['title' => 'PDF Tools', 'slug' => 'pdf-tools']);
    $tool = Tool::create(['name' => 'PDF to Word', 'title' => 'PDF to Word', 'category_id' => $category->id, 'is_active' => true]);
    $this->get('/ar')->assertSuccessful()
        ->assertSee('href="/ar/tools"', false)
        ->assertSee('href="/ar/blog"', false)
        ->assertSee('action="/ar/tools"', false)
        ->assertSee('"url":"https://www.filenewer.test/ar"', false);
    $this->get('/fr/tools/'.$tool->slug)->assertSuccessful()
        ->assertSee('"url":"https://www.filenewer.test/fr/tools/'.$tool->slug.'"', false)
        ->assertSee('"inLanguage":"fr"', false);

    expect(LocalizedUrl::to('/ar/blog?page=2&lang=ar#content', 'fr'))->toBe('/fr/blog?page=2#content');
});

it('rejects invalid explicit language URLs', function (string $query) {
    $this->get('/tools?'.$query)->assertNotFound();
})->with(['lang=de', 'lang=', 'lang[]=ar', 'lang=..%2Far']);
