<?php

namespace App\Http\Controllers;

use App\Models\Blog;
use App\Models\Category;
use App\Models\Page;
use App\Models\Tool;
use App\Support\LanguageSeo;
use App\Support\LocalizedUrl;
use Illuminate\Database\Eloquent\Model;
use Spatie\Sitemap\Sitemap;
use Spatie\Sitemap\Tags\Url;

class SitemapController extends Controller
{
    public function index()
    {
        $sitemap = Sitemap::create();

        foreach (['/', '/tools', '/blog', '/pages', '/contact'] as $path) {
            $this->addLanguages($sitemap, $path);
        }

        Category::whereHas('tools', fn ($query) => $query->where('is_active', true))->each(function (Category $category) use ($sitemap): void {
            $this->addLanguages($sitemap, '/tools?'.http_build_query(['category' => $category->slug]));
        });

        Page::where('is_published', true)->each(function (Page $page) use ($sitemap): void {
            $this->addLanguages($sitemap, '/pages/'.$page->slug, $page);
        });

        Blog::where('is_published', true)->each(function (Blog $blog) use ($sitemap): void {
            $this->addLanguages($sitemap, '/blog/'.$blog->slug, $blog);
        });

        Tool::where('is_active', true)->each(function (Tool $tool) use ($sitemap): void {
            $this->addLanguages($sitemap, '/tools/'.$tool->slug, $tool);
        });

        return $sitemap->toResponse(request());
    }

    private function addLanguages(Sitemap $sitemap, string $path, ?Model $record = null): void
    {
        $locales = LanguageSeo::locales($record);

        foreach ($locales as $locale) {
            $url = Url::create(LocalizedUrl::absolute($path, $locale));

            foreach ($locales as $alternate) {
                $url->addAlternate(LocalizedUrl::absolute($path, $alternate), config('app.supported_locales.'.$alternate.'.language'));
            }

            $url->addAlternate(LocalizedUrl::absolute($path, 'en'), 'x-default');

            if ($record?->updated_at) {
                $url->setLastModificationDate($record->updated_at);
            }

            $sitemap->add($url);
        }
    }
}
