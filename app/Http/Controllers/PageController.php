<?php

namespace App\Http\Controllers;

use App\Models\Page;

class PageController extends Controller
{
    public function show($slug)
    {
        $page = Page::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $title = $page->localized('title');
        $description = \App\Support\LanguageSeo::description($page);

        return view('page.show', compact('page', 'title', 'description'), ['seoRecord' => $page]);
    }

    public function index()
    {
        $pages = Page::where('is_published', true)->get();

        $title = __('All Pages | Filenewer');
        $description = __('Browse all Filenewer pages: guides, policies and resources about our online file conversion and processing tools.');

        return view('page.index', compact('pages', 'title', 'description'));
    }
}
