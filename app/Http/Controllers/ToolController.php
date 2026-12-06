<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Tool;
use Illuminate\Http\Request;

class ToolController extends Controller
{
    public function index(Request $request)
    {
        $categories = Category::with(['tools' => function ($q) {
            $q->where('is_active', true)
                ->orderBy('order');
        }]);

        if ($request->input('category')) {
            $categories->where('slug', $request->input('category'));
        }

        $categories = $categories->get();

        // Default SEO
        $title = __('Free Online File Tools – PDF, Word, Excel & Image | Filenewer');
        $description = __('Convert, compress, edit and generate files instantly. 60+ free tools for PDF, images, Word documents, CSV data and more. No sign-up required.');

        // If URL contains /tools
        if (\App\Support\LocalizedUrl::is($request, 'tools', 'tools/*')) {
            $title = __('Free Online File Tools - PDF, Image & Document | Filenewer');
            $description = __('Explore 60+ free online file tools to convert, compress, edit, merge, split, generate, and optimize PDFs, images, documents, spreadsheets, videos, and more. Fast, secure, and no registration required.');
        }

        // Category-specific SEO
        if ($request->filled('category') && $categories->isNotEmpty()) {
            $category = $categories->first();
            $title = __(':category — Free Online Tools', ['category' => $category->localized('title')]);
            $description = $category->localized('description')
                ?: __('Discover free :category tools to convert, edit, optimize, and manage your files online. Fast, secure, and easy to use with no installation required.', ['category' => $category->localized('title')]);
        }

        return view('tools.index', compact('categories', 'title', 'description'));
    }

    public function show(string $slug)
    {
        $tool = Tool::with('category')
            ->where('slug', $slug)
            ->where('is_active', true)
            ->firstOrFail();

        $relatedTools = Tool::where('category_id', $tool->category_id)
            ->where('id', '!=', $tool->id)
            ->where('is_active', true)
            ->orderBy('order')
            ->take(6)
            ->get();

        $title = $tool->localized('title') ?: $tool->localized('name');
        $description = $tool->localizedDescription() ?? '';
        $tags = implode(', ', $tool->localized('tags'));

        $viewName = 'tools.'.$tool->slug;

        if (in_array($tool->slug, ['image-to-jpg', 'image-to-png', 'resize-image', 'crop-image', 'watermark-image', 'image-converter', 'blur-image'], true)) {
            $viewName = 'tools.partials.image-editor';
        }

        if (view()->exists($viewName)) {
            return view($viewName, compact('tool', 'relatedTools', 'title', 'description', 'tags'));
        }

        // fallback
        return view('tools.show', compact('tool', 'relatedTools', 'title', 'description', 'tags'));
    }

    public function pdfToWord()
    {
        $title = __('Convert PDF to Word Online Free');
        $description = __('Convert PDF files to editable Word documents online for free. No registration required. Fast, secure, and high-quality conversion.');

        return view('tools.pdf-to-word', compact('title', 'description'));
    }

    public function csvToSql()
    {
        $title = __('CSV to SQL Converter Online');
        $description = __('Convert CSV files into SQL INSERT statements instantly. Free, fast, and easy-to-use CSV to SQL converter for developers and analysts.');

        return view('tools.csv-to-sql', compact('title', 'description'));
    }

    public function ImageCompressor()
    {
        $title = __('Compress Images Online Free');
        $description = __('Compress JPG, PNG, and WebP images online for free. Reduce file size without losing quality and improve website performance.');

        return view('tools.image-compressor', compact('title', 'description'));
    }

    public function pdfMerge()
    {
        $title = __('Merge PDF Files Online Free');
        $description = __('Merge multiple PDF files into one document online for free. Fast, secure, and easy-to-use PDF merger tool.');

        return view('tools.pdf-merge', compact('title', 'description'));
    }

    public function csvToJson()
    {
        $title = __('CSV to JSON Converter Online');
        $description = __('Convert CSV data to JSON format instantly. Free, fast, and accurate CSV to JSON converter for developers and data processing.');

        return view('tools.csv-to-json', compact('title', 'description'));
    }
}
