<?php

use App\Http\Controllers\ProfileController;
use App\Http\Controllers\Admin\DashboardController;
use App\Http\Controllers\Admin\SettingController;
use App\Http\Controllers\Admin\PageController;
use App\Http\Controllers\Admin\PostController;
use App\Http\Controllers\Admin\BrandController;
use App\Http\Controllers\Admin\SocialAccountController;
use App\Http\Controllers\Admin\ContentController;
use App\Http\Controllers\Admin\AiGeneratorController;
use App\Http\Controllers\Admin\CalendarController;
use App\Http\Controllers\Admin\MediaAssetController;
use App\Http\Controllers\Admin\IntegrationController;
use Illuminate\Support\Facades\Route;
use Inertia\Inertia;

use App\Http\Controllers\HomeController;

Route::get('/', fn () => Inertia::render('Landing'))->name('home');


Route::get('/dashboard', function () {
    return redirect()->route('admin.dashboard');
})->middleware(['auth', 'verified', 'can:access workspace'])->name('dashboard');

Route::middleware('auth')->group(function () {
    Route::get('/profile', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::patch('/profile', [ProfileController::class, 'update'])->name('profile.update');
    Route::delete('/profile', [ProfileController::class, 'destroy'])->name('profile.destroy');
});

// Admin CMS Routes
Route::middleware(['auth', 'can:access workspace'])->prefix('admin')->name('admin.')->group(function () {
    Route::get('/dashboard', [DashboardController::class, 'index'])->name('dashboard');

    Route::middleware('can:access marketing')->group(function () {
        Route::middleware('can:manage integrations')->group(function () {
            Route::get('integrations', [IntegrationController::class, 'index'])->name('integrations.index');
            Route::put('integrations/{provider}', [IntegrationController::class, 'update'])->name('integrations.update');
            Route::delete('integrations/{provider}', [IntegrationController::class, 'destroy'])->name('integrations.destroy');
        });
        Route::middleware('can:manage brands')->group(function () {
            Route::get('brands/{brand}/logo', [BrandController::class, 'logo'])->name('brands.logo');
            Route::resource('brands', BrandController::class)->except('show');
        });
        Route::resource('social-accounts', SocialAccountController::class)
            ->only(['index', 'store', 'update', 'destroy'])->middleware('can:manage social accounts');
        Route::middleware('can:manage contents')->group(function () {
            Route::resource('contents', ContentController::class)->except('show');
            Route::post('contents/{content}/duplicate', [ContentController::class, 'duplicate'])->name('contents.duplicate');
            Route::get('ai-generator', [AiGeneratorController::class, 'index'])->name('ai-generator.index');
            Route::post('ai-generator/generate', [AiGeneratorController::class, 'generate'])->name('ai-generator.generate');
            Route::post('ai-generator/save-draft', [AiGeneratorController::class, 'saveDraft'])->name('ai-generator.save-draft');
            Route::get('calendar', [CalendarController::class, 'index'])->name('calendar.index');
            Route::patch('calendar/publications/{publication}', [CalendarController::class, 'updatePublication'])->name('calendar.publications.update');
        });
        Route::middleware('can:manage media')->group(function () {
            Route::get('media/{media}/file', [MediaAssetController::class, 'file'])->name('media.file');
            Route::resource('media', MediaAssetController::class)->parameters(['media' => 'media'])->only(['index', 'store', 'update', 'destroy']);
        });
    });
    
    // Settings
    Route::get('/settings', [SettingController::class, 'index'])->middleware('can:manage settings')->name('settings.index');
    Route::post('/settings', [SettingController::class, 'update'])->middleware('can:manage settings')->name('settings.update');

    // Pages
    Route::middleware('can:manage pages')->group(function () {
        Route::resource('pages', PageController::class)->except(['create', 'show']);
        Route::put('pages/{page}/sections/{section}', [PageController::class, 'updateSection'])->scopeBindings()->name('pages.sections.update');
        Route::get('/cms-preview', [HomeController::class, 'index'])->name('cms.preview');
    });

    // Posts & Categories
    Route::middleware('can:manage posts')->group(function () {
        Route::resource('posts', PostController::class)->except('show');
        Route::post('categories', [PostController::class, 'storeCategory'])->name('categories.store');
        Route::delete('categories/{category}', [PostController::class, 'destroyCategory'])->name('categories.destroy');
    });
});

require __DIR__.'/auth.php';
