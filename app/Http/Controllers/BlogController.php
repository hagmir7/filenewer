<?php

namespace App\Http\Controllers;

use App\Models\Blog;

class BlogController extends Controller
{
    public function index()
    {
        $blogs = Blog::where('is_published', true)
            ->latest('published_at')
            ->paginate(10)->withQueryString();

        return view('blog.index', [
            'blogs' => $blogs,
            'title' => 'Blog - Filenewer',
            'description' => 'Explore the Filenewer Blog for expert tutorials, file conversion guides, productivity tips, and the latest insights on PDF, image, document, video, and data tools. Learn how to work smarter with free online file utilities.',
        ]);
    }

    public function show($slug)
    {
        $blog = Blog::where('slug', $slug)
            ->where('is_published', true)
            ->firstOrFail();

        $recommended = Blog::where('is_published', true)
            ->where('id', '!=', $blog->id)
            ->inRandomOrder()
            ->limit(3)
            ->get();

        $description = \App\Support\LanguageSeo::description($blog);
        $image = $blog->featured_image;
        $title = $blog->localized('title');

        return view('blog.show', compact('blog', 'title', 'description', 'image', 'recommended'), ['seoRecord' => $blog]);
    }
}
