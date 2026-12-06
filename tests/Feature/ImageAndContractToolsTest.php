<?php

use App\Models\Category;
use App\Models\Tool;
use App\Support\LocalizedUrl;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->withoutVite();
});

it('renders dedicated API forms in every public language', function (string $locale) {
    $category = Category::create(['title' => 'Image Tools', 'slug' => 'image-tools']);
    foreach (['image-to-jpg', 'image-to-png', 'resize-image', 'crop-image', 'watermark-image', 'image-converter', 'blur-image', 'contract-generator'] as $slug) {
        Tool::withoutEvents(fn () => Tool::create([
            'name' => 'Test tool', 'slug' => $slug, 'title' => 'Test tool', 'category_id' => $category->id,
            'description' => 'Description', 'is_active' => true,
        ]));
        $response = $this->get(LocalizedUrl::to('/tools/'.$slug, $locale))->assertSuccessful();
        $response->assertViewIs($slug === 'contract-generator' ? 'tools.contract-generator' : 'tools.partials.image-editor')
            ->assertSee('data-api-url="https://api.filenewer.com/api/tools/'.$slug.'"', false)
            ->assertSee('data-api-messages', false)
            ->assertSee('id="tool-guide-heading"', false)
            ->assertDontSee('/tools/'.$slug.'/process');
        if ($slug === 'contract-generator') {
            $response->assertSee('name="party_a_name"', false)->assertSee('name="governing_law"', false)
                ->assertSee('name="language"', false)->assertSee('value="docx"', false);
        } else {
            $response->assertSee('name="'.($slug === 'image-converter' ? 'files' : 'file').'"', false);
        }
    }
})->with(['en', 'ar', 'fr', 'es', 'hi', 'zh_CN']);
