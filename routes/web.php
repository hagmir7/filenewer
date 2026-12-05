<?php

use App\Http\Controllers\Auth\FacebookAuthController;
use App\Http\Controllers\Auth\GithubAuthController;
use App\Http\Controllers\Auth\GoogleAuthController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BlogController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\ExcelToPdfController;
use App\Http\Controllers\PageController;
use App\Http\Controllers\PdfToWordController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\ToolController;
use Illuminate\Support\Facades\Route;

Route::post('/language', \App\Http\Controllers\LocaleController::class)->name('locale.update');

Route::prefix('auth')->group(function () {
    Route::get('/facebook', [FacebookAuthController::class, 'redirect'])->name('facebook.login');
    Route::get('/facebook/callback', [FacebookAuthController::class, 'callback']);
    Route::get('/google', [GoogleAuthController::class, 'redirect'])->name('google.login');
    Route::get('/google/callback', [GoogleAuthController::class, 'callback']);
});

Route::get('/auth/github', [GithubAuthController::class, 'redirect'])->name('github.login');

Route::get('/auth/github/callback', [GithubAuthController::class, 'callback']);

Route::get('/sitemap.xml', [SitemapController::class, 'index']);

// Route::get('/', [ExcelToPdfController::class, 'index'])->name('excel.index');
Route::post('/convert', [ExcelToPdfController::class, 'convert'])->name('excel.convert');

Route::prefix('pdf-to-word')->name('tools.pdf-to-word.')->group(function () {
    Route::get('/', [PdfToWordController::class, 'index'])->name('index');
    Route::post('/convert', [PdfToWordController::class, 'convert'])->name('convert');
    Route::get('/download/{id}', [PdfToWordController::class, 'download'])->name('download');
});

$publicRoutes = function (): void {
    Route::get('/', [ToolController::class, 'index'])->name('home');
    Route::view('/home', 'welcome')->name('legacy.home');
    Route::get('/login', [AuthController::class, 'login'])->name('login');
    Route::get('/signup', [AuthController::class, 'signup'])->name('signup');
    Route::get('/forgot-password', [AuthController::class, 'forgotPassword'])->name('forgot-password');
    Route::post('/signup', [AuthController::class, 'store'])->name('signup.store');
    Route::post('/login', [AuthController::class, 'loginStore'])->name('login.store');
    Route::get('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/tools', [ToolController::class, 'index']);
    Route::get('/tools/{slug}', [ToolController::class, 'show']);
    Route::get('/contact', [ContactController::class, 'index'])->name('contact');
    Route::post('/contact', [ContactController::class, 'store'])->name('contact.store');
    Route::get('/blog', [BlogController::class, 'index']);
    Route::get('/blog/{slug}', [BlogController::class, 'show']);
    Route::get('/pages', [PageController::class, 'index']);
    Route::get('/pages/{slug}', [PageController::class, 'show']);
};

foreach (config('app.supported_locales') as $locale => $language) {
    Route::prefix($locale === 'en' ? '' : $language['language'])
        ->name($locale === 'en' ? '' : $locale.'.')
        ->group($publicRoutes);
}

Route::get('/en/{path?}', fn () => abort(404))->where('path', '.*');
