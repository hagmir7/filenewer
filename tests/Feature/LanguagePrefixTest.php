<?php

use App\Models\Blog;
use App\Models\User;
use App\Support\LocalizedUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('serves public pages under their language prefix', function (string $locale, string $prefix, string $language) {
    foreach (['', '/tools', '/blog', '/pages', '/contact', '/login', '/signup', '/forgot-password'] as $path) {
        $url = $prefix.$path;
        $this->withSession(['locale' => $locale === 'fr' ? 'ar' : 'fr'])
            ->get($url === '' ? '/' : $url)
            ->assertSuccessful()
            ->assertHeader('Content-Language', $language)
            ->assertSee('lang="'.$language.'"', false)
            ->assertSessionHas('locale', $locale);
    }

    expect(LocalizedUrl::to('/tools', $locale))->toBe($prefix.'/tools')
        ->and(LocalizedUrl::to('/ar/tools?category=pdf-tools#controls', $locale))->toBe($prefix.'/tools?category=pdf-tools#controls');
})->with([
    ['en', '', 'en'], ['ar', '/ar', 'ar'], ['fr', '/fr', 'fr'], ['es', '/es', 'es'], ['hi', '/hi', 'hi'], ['zh_CN', '/zh-CN', 'zh-CN'],
]);

it('permanently redirects old language URLs and English prefixes', function (string $old, string $target) {
    $this->get($old)->assertStatus(301)->assertRedirect($target);
    $this->get($target)->assertSuccessful();
})->with([
    ['/?lang=ar', '/ar'],
    ['/tools?category=pdf-tools&lang=fr', '/fr/tools?category=pdf-tools'],
    ['/tools?lang=en', '/tools'],
    ['/en', '/'],
    ['/en/tools?category=pdf-tools', '/tools?category=pdf-tools'],
    ['/fr/tools?lang=ar', '/fr/tools'],
    ['/?lang=zh_CN', '/zh-CN'],
    ['/fr/tools?lang=en', '/fr/tools'],
]);

it('normalizes trailing slashes on language homepages', function () {
    $request = Illuminate\Http\Request::create('/fr/');
    $request->setLaravelSession(app('session')->driver());
    $response = (new App\Http\Middleware\SetLocale)->handle($request, fn () => new Symfony\Component\HttpFoundation\Response);

    expect($response->getStatusCode())->toBe(301)
        ->and(parse_url($response->headers->get('Location'), PHP_URL_PATH))->toBe('/fr');
});

it('submits translated forms to prefixed endpoints', function (string $locale) {
    foreach (['/login', '/signup', '/contact'] as $path) {
        $target = LocalizedUrl::to($path, $locale);
        $this->get($target)->assertSuccessful()->assertSee('action="'.$target.'"', false);
        $this->withSession(['locale' => 'en'])->postJson($target, [])->assertUnprocessable()
            ->assertHeader('Content-Language', config('app.supported_locales.'.$locale.'.language'));
    }
})->with(['en', 'ar', 'fr', 'es', 'hi', 'zh_CN']);

it('preserves language through login and logout while keeping English URLs unprefixed', function () {
    $user = User::factory()->create();
    $this->post('/fr/login', ['email' => $user->email, 'password' => 'password'])
        ->assertRedirect('/fr');
    $this->assertAuthenticatedAs($user);
    $this->get('/fr')->assertSuccessful()->assertSee('href="/fr/logout"', false);
    $this->get('/fr/logout')->assertRedirect('/fr/login');
    $this->assertGuest();

    expect(route('home', [], false))->toBe('/')
        ->and(route('fr.home', [], false))->toBe('/fr')
        ->and(route('google.login', [], false))->toBe('/auth/google');
    $this->get('/tools')->assertSuccessful()->assertHeader('Content-Language', 'en')
        ->assertDontSee('href="/en/', false);
});

it('rejects unsupported prefixes and does not expose localized technical routes', function () {
    foreach (['/de/tools', '/ar/sitemap.xml', '/fr/auth/google', '/fr/convert', '/en/admin'] as $path) {
        $this->get($path)->assertNotFound();
    }
});

it('keeps pagination links inside the selected language', function () {
    $author = User::factory()->create();
    for ($index = 1; $index <= 11; $index++) {
        Blog::create([
            'title' => 'Pagination article '.$index, 'content' => '<p>Article content.</p>',
            'user_id' => $author->id, 'is_published' => true, 'published_at' => now(),
        ]);
    }
    $response = $this->get('/fr/blog')->assertSuccessful();
    $document = new DOMDocument;
    $document->loadHTML($response->getContent(), LIBXML_NOERROR | LIBXML_NOWARNING | LIBXML_NONET);
    $links = (new DOMXPath($document))->query('//a[contains(@href, "page=2")]');
    expect($links->length)->toBeGreaterThan(0);
    foreach ($links as $link) {
        expect(parse_url($link->getAttribute('href'), PHP_URL_PATH))->toBe('/fr/blog')
            ->and($link->getAttribute('href'))->not->toContain('lang=');
    }
    $this->get('/fr/blog?page=2')->assertSuccessful()->assertHeader('Content-Language', 'fr');
});
