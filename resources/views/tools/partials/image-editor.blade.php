@extends('layouts.base')
@pushOnce('scripts', 'tool-ld-json')
    <x-ld-json :tool="$tool" />
@endPushOnce
@section('content')
<x-tool-hero :tool="$tool" />
@php
    $slug = $tool->slug;
    $batch = $slug === 'image-converter';
    $formats = ['original' => 'Keep original format', 'jpg' => 'JPG', 'png' => 'PNG', 'webp' => 'WebP', 'gif' => 'GIF', 'bmp' => 'BMP', 'tiff' => 'TIFF', 'avif' => 'AVIF', 'ico' => 'ICO'];
@endphp
<section class="pb-10 sm:pb-16">
    <div class="max-w-5xl mx-auto px-3 sm:px-6">
        <form method="post" action="https://api.filenewer.com/api/tools/{{ $slug }}" data-image-tool="{{ $slug }}" data-api-url="https://api.filenewer.com/api/tools/{{ $slug }}" class="overflow-hidden rounded-2xl border border-fn-text/8 bg-fn-surface shadow-2xl" enctype="multipart/form-data">
            <x-api-tool-steps />
            <div class="p-4 sm:p-6 lg:p-10">
                <div data-api-editor class="space-y-5 sm:space-y-6">
                    <div class="grid gap-4 sm:gap-6 lg:grid-cols-2 lg:gap-8">
                        <div class="min-w-0 space-y-4">
                            <div data-image-drop class="group relative cursor-pointer rounded-2xl border-2 border-dashed border-fn-text/15 p-6 text-center transition-colors hover:border-fn-blue/40 hover:bg-fn-blue/4 focus-within:border-fn-blue sm:p-8">
                                <div aria-hidden="true" class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl border border-fn-red/20 bg-fn-red/10 text-fn-red">
                                    <svg class="h-7 w-7" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3" /><circle cx="8.5" cy="8.5" r="1.5" /><path d="m21 15-5-5L6 21M3 16l4-4 3 3" /></svg>
                                </div>
                                <h2 class="mb-1.5 text-base font-bold">{{ $batch ? __('Drop your images here') : __('Drop your image here') }}</h2>
                                <p class="mb-4 text-sm text-fn-text3">{{ __('or click to browse') }}</p>
                                <div class="pointer-events-none inline-flex items-center justify-center gap-2 rounded-lg bg-fn-blue px-4 py-2 text-sm font-semibold text-white">
                                    <svg width="17" height="17" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 8l5-5 5 5M12 3v12" /></svg>
                                    {{ $batch ? __('Choose images') : __('Choose Image File') }}
                                </div>
                                <p class="mt-5 text-xs leading-relaxed text-fn-text3 sm:text-sm">{{ $batch ? __('Up to eight images. Uploads must total 50 MB or less.') : __('Upload one image, up to 50 MB including any logo.') }}</p>
                                <input type="file" name="{{ $batch ? 'files' : 'file' }}" id="api-{{ $batch ? 'files' : 'file' }}" aria-label="{{ __('Choose images') }}" accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,.tif,.tiff,.ico,.avif,.heic,.heif" @if ($batch) multiple @endif required class="absolute inset-0 h-full w-full cursor-pointer opacity-0">
                            </div>
                            <details class="text-xs leading-relaxed text-fn-text3"><summary class="cursor-pointer">{{ __('Supported formats') }}</summary><p class="mt-2">JPG, PNG, WebP, GIF, BMP, TIFF, ICO, AVIF, HEIC. {{ __('Animated and multipage inputs use the first frame only. AVIF and HEIC support depends on the service.') }}</p></details>
                            <div data-source-summary class="hidden items-center gap-3 rounded-xl border border-fn-text/8 bg-fn-surface2 p-3 sm:p-4">
                                <div aria-hidden="true" class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl border border-fn-red/20 bg-fn-red/10 text-fn-red">
                                    <svg width="21" height="21" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="3" width="18" height="18" rx="3" /><path d="m3 16 5-5 4 4 4-4 5 5" /></svg>
                                </div>
                                <p data-file-list class="min-w-0 flex-1 whitespace-pre-line break-all text-xs font-semibold sm:text-sm" dir="auto"></p>
                                <button type="button" data-remove-source aria-label="{{ __('Remove file') }}" class="flex h-11 w-11 shrink-0 items-center justify-center rounded-xl text-fn-text3 transition-colors hover:bg-fn-red/10 hover:text-fn-red">
                                    <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" aria-hidden="true"><path d="m6 6 12 12M6 18 18 6" /></svg>
                                </button>
                            </div>
                            @if (in_array($slug, ['resize-image', 'crop-image', 'blur-image', 'watermark-image'], true))
                                <div class="rounded-xl border border-fn-text/8 bg-fn-surface2 p-4">
                                    @if ($slug === 'resize-image')
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <x-tool-field name="mode" label="Resize mode" type="select" value="dimensions" :options="['dimensions'=>'Dimensions','percentage'=>'Percentage','fit'=>'Fit inside bounds','cover'=>'Fill and crop','stretch'=>'Stretch']" />
                                            <x-tool-field name="preset" label="Size preset" type="select" value="" :options="[''=>'Custom size','instagram-square'=>'Instagram square','instagram-portrait'=>'Instagram portrait','story'=>'Story','facebook-cover'=>'Facebook cover','youtube-thumbnail'=>'YouTube thumbnail']" />
                                            <div data-dimension-fields class="grid grid-cols-2 gap-3 sm:col-span-2">
                                                <x-tool-field name="width" label="Width (px)" type="number" min="1" max="12000" step="1" />
                                                <x-tool-field name="height" label="Height (px)" type="number" min="1" max="12000" step="1" />
                                            </div>
                                            <div data-percentage-fields class="hidden">
                                                <x-tool-field name="percentage" label="Percentage" type="number" value="100" min="0.1" max="1000" step="0.1" />
                                            </div>
                                            <x-tool-field name="keep_aspect_ratio" label="Keep aspect ratio" type="checkbox" :value="true" />
                                            <x-tool-field name="allow_upscale" label="Allow enlargement" type="checkbox" :value="false" />
                                        </div>
                                    @elseif ($slug === 'crop-image')
                                        <x-tool-field name="ratio" label="Crop ratio" type="select" value="free" :options="['free'=>'Free selection','1:1'=>'1:1','4:3'=>'4:3','16:9'=>'16:9','3:4'=>'3:4','9:16'=>'9:16']" />
                                    @elseif ($slug === 'blur-image')
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div class="sm:col-span-2"><x-tool-field name="mode" label="Blur mode" type="choice" value="full" :options="['full'=>'Whole image','region'=>'Selected region','background'=>'Background']" /></div>
                                            <div class="sm:col-span-2"><x-tool-field name="radius" label="Blur radius" type="range" value="12" min="1" max="100" step="0.1" required /></div>
                                            <div data-blur-region-options class="grid grid-cols-2 gap-3 sm:col-span-2"><x-tool-field name="shape" label="Selection shape" type="select" value="rectangle" :options="['rectangle'=>'Rectangle','ellipse'=>'Ellipse']" />
                                            <x-tool-field name="feather" label="Edge feathering" type="range" value="8" min="0" max="100" step="0.1" required /></div>
                                        </div>
                                    @elseif ($slug === 'watermark-image')
                                        <div class="grid gap-3 sm:grid-cols-2">
                                            <div class="sm:col-span-2"><x-tool-field name="watermark_type" label="Watermark type" type="choice" value="text" :options="['text'=>'Text','image'=>'Logo image']" /></div>
                                            <div data-watermark-text class="space-y-3 sm:col-span-2">
                                                <x-tool-field name="text" label="Watermark text" value="CONFIDENTIAL" maxlength="300" required />
                                                <div class="grid grid-cols-2 gap-3">
                                                    <x-tool-field name="font_size" label="Font size (px)" type="range" value="36" min="8" max="512" step="1" />
                                                    <x-tool-field name="color" label="Text color" type="color" value="#ffffff" />
                                                </div>
                                            </div>
                                            <div data-watermark-logo class="hidden space-y-3 sm:col-span-2">
                                                <x-tool-field name="logo" label="Logo image" type="file" accept=".jpg,.jpeg,.png,.webp,.gif,.bmp,.tif,.tiff,.ico,.avif,.heic,.heif" />
                                                <x-tool-field name="scale" label="Logo width (%)" type="range" value="20" min="1" max="100" step="1" />
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            @endif
                        </div>
                        <div class="min-w-0 space-y-4">
                            <div data-preview-placeholder class="rounded-xl border border-fn-text/8 bg-fn-surface2 p-4">
                                <h2 class="mb-3 text-sm font-semibold text-fn-text2">{{ __('Preview') }}</h2>
                                <div class="flex min-h-48 flex-col items-center justify-center gap-3 rounded-xl border border-fn-text/8 bg-fn-surface p-6 text-center text-fn-text3">
                                    <svg width="36" height="36" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4" aria-hidden="true"><rect x="3" y="3" width="18" height="18" rx="3" /><path d="m3 16 5-5 4 4 4-4 5 5" /></svg>
                                    <p class="text-sm">{{ __('Choose an image first.') }}</p>
                                </div>
                            </div>
                            <div data-image-preview class="hidden space-y-3 rounded-xl border border-fn-text/8 bg-fn-surface2 p-4">
                                <h2 class="text-sm font-semibold text-fn-text2">{{ $slug === 'watermark-image' ? __('Live Preview') : (in_array($slug, ['crop-image', 'blur-image'], true) ? __('Selection preview') : __('Preview')) }}</h2>
                                <p data-image-dimensions class="text-sm text-fn-text3" dir="ltr"></p>
                                <div class="overflow-hidden rounded-xl bg-fn-bg p-2" dir="ltr">
                                    <canvas data-selection-canvas class="mx-auto block max-h-64 max-w-full touch-none rounded-lg sm:max-h-72" aria-label="{{ __('Image selection canvas') }}"></canvas>
                                </div>
                                @if ($slug === 'watermark-image')
                                    <p class="text-xs leading-relaxed text-fn-text3">{{ __('Approximate preview — actual output may vary') }}</p>
                                @endif
                                @if (in_array($slug, ['crop-image', 'blur-image'], true))
                                    <p class="text-xs leading-relaxed text-fn-text3">{{ __('Drag over the image to select a region, or enter exact pixel coordinates below. This preview shows the selection; the processed image appears after submission.') }}</p>
                                @endif
                            </div>
                            <p data-preview-warning class="hidden text-sm text-fn-amber" role="status"></p>
                            @if (in_array($slug, ['crop-image', 'blur-image'], true))
                                <fieldset data-region-fields class="space-y-3 rounded-xl border border-fn-text/8 bg-fn-surface2 p-4">
                                    <legend class="mb-3 font-semibold">{{ __('Region in original pixels') }}</legend>
                                    <div class="grid grid-cols-2 gap-3 sm:grid-cols-2" dir="ltr">
                                        <x-tool-field name="x" label="X coordinate" type="number" value="0" min="0" step="1" required />
                                        <x-tool-field name="y" label="Y coordinate" type="number" value="0" min="0" step="1" required />
                                        <x-tool-field name="width" label="Width (px)" type="number" min="1" max="12000" step="1" required />
                                        <x-tool-field name="height" label="Height (px)" type="number" min="1" max="12000" step="1" required />
                                    </div>
                                    <p class="text-xs leading-relaxed text-fn-text3">{{ __('Coordinates use the original image after orientation is applied, not the scaled preview.') }}</p>
                                </fieldset>
                            @endif
                            @if ($slug === 'watermark-image')
                                <div class="space-y-4 rounded-xl border border-fn-text/8 bg-fn-surface2 p-4">
                                    <x-tool-field name="position" label="Position" type="position" value="bottom-right" :options="['top-left'=>'Top left','top-center'=>'Top center','top-right'=>'Top right','middle-left'=>'Middle left','center'=>'Center','middle-right'=>'Middle right','bottom-left'=>'Bottom left','bottom-center'=>'Bottom center','bottom-right'=>'Bottom right','tile'=>'Tiled']" />
                                    <div class="grid grid-cols-2 gap-3">
                                        <x-tool-field name="opacity" label="Opacity (%)" type="range" value="50" min="0" max="100" step="1" />
                                        <x-tool-field name="rotation" label="Rotation (degrees)" type="range" value="0" min="-360" max="360" step="0.1" />
                                    </div>
                                    <x-tool-field name="margin" label="Margin (px)" type="number" value="20" min="0" max="5000" step="1" />
                                </div>
                            @endif
                            <fieldset class="space-y-3 rounded-xl border border-fn-text/8 bg-fn-surface2 p-4">
                                <legend class="px-1 text-sm font-semibold">{{ __('Export settings') }}</legend>
                                <div class="grid gap-3 sm:grid-cols-2">
                                    @if (! in_array($slug, ['image-to-jpg', 'image-to-png'], true))
                                        <x-tool-field name="output_format" label="Output format" type="select" :value="$batch ? 'png' : 'original'" :options="$batch ? array_diff_key($formats, ['original' => true]) : $formats" required />
                                    @endif
                                    <div data-jpeg-options>
                                        <x-tool-field name="quality" label="Quality (1–100; JPG 60–100)" type="number" value="92" min="1" max="100" step="1" />
                                    </div>
                                    <div data-background-options>
                                        <x-tool-field name="background" label="Background color" type="color" value="#ffffff" />
                                    </div>
                                    <div data-png-options class="space-y-4">
                                        <x-tool-field name="reduce_colors" label="Reduce PNG colors" type="checkbox" :value="false" hint="Optional palette reduction can change image fidelity." />
                                    </div>
                                    <div data-palette-options>
                                        <x-tool-field name="colors" label="Palette colors" type="number" value="256" min="2" max="256" step="1" />
                                    </div>
                                    <div data-webp-options>
                                        <x-tool-field name="lossless" label="Lossless WebP" type="checkbox" :value="false" />
                                    </div>
                                    <div data-tiff-options>
                                        <x-tool-field name="tiff_compression" label="TIFF compression" type="select" value="tiff_lzw" :options="['tiff_lzw'=>'LZW','tiff_adobe_deflate'=>'Deflate','raw'=>'Uncompressed']" />
                                    </div>
                                </div>
                            </fieldset>
                        </div>
                    </div>
                    <div class="flex flex-col gap-3 sm:flex-row">
                        <button type="submit" data-api-submit class="inline-flex min-h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-fn-blue px-6 py-3.5 text-sm font-bold text-white transition-colors hover:bg-fn-blue-l disabled:opacity-50 sm:text-base">
                            <svg width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="m13 7 5 5-5 5M6 7l5 5-5 5" /></svg>
                            {{ __('Process image') }}
                        </button>
                        <button type="reset" class="min-h-11 rounded-xl border border-fn-text/10 bg-fn-surface2 px-6 py-3 text-sm font-semibold text-fn-text2 transition-colors hover:text-fn-text">{{ __('Reset') }}</button>
                    </div>
                </div>
                <x-api-tool-result />
            </div>
            <x-api-tool-messages />
        </form>
    </div>
</section>
<x-tools-content :tool="$tool" />
<x-tools-section />
@endsection
