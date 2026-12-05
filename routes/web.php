<?php

use App\Http\Controllers\Admin\DocImageController;
use App\Http\Controllers\Admin\DocPageController;
use App\Http\Controllers\Admin\LogbookController as AdminLogbookController;
use App\Http\Controllers\Admin\RedirectLinkController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DocsController;
use App\Http\Controllers\LandingController;
use App\Http\Controllers\LogbookController;
use App\Http\Controllers\MailchimpSanitizerController;
use App\Http\Controllers\RedirectResolverController;
use App\Http\Controllers\WorshipServicesGalleryController;
use App\Http\Middleware\EnsureLogbookAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

// -------------------------------------------------------------------------
// Public Landing Page
// -------------------------------------------------------------------------
Route::get('/', [LandingController::class, 'index'])->name('home');

// -------------------------------------------------------------------------
// Authentication
// -------------------------------------------------------------------------
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->name('login.attempt');
});

Route::post('/logout', [AuthController::class, 'logout'])
    ->middleware('auth')
    ->name('logout');

// -------------------------------------------------------------------------
// Authenticated Toolbox Dashboard & Admin Tools
// -------------------------------------------------------------------------
Route::middleware('auth')->group(function (): void {
    Route::get('/admin', [DashboardController::class, 'index'])->name('dashboard');

    // Link Redirect Manager
    Route::get('/tools/links', [RedirectLinkController::class, 'index'])->name('admin.links.index');
    Route::post('/tools/links', [RedirectLinkController::class, 'store'])->name('admin.links.store');
    Route::delete('/tools/links/{redirectLink}', [RedirectLinkController::class, 'destroy'])->name('admin.links.destroy');

    // Tech Team Logbook & Issue Tracker (Admin)
    Route::get('/tools/logbook', [AdminLogbookController::class, 'index'])->name('admin.logbook.index');
    Route::post('/tools/logbook/test-email', [AdminLogbookController::class, 'sendTestEmail'])->name('admin.logbook.test-email');
    Route::post('/tools/logbook/preview-markdown', [AdminLogbookController::class, 'previewMarkdown'])->name('admin.logbook.preview-markdown');
    Route::get('/tools/logbook/{techLog}', [AdminLogbookController::class, 'show'])
        ->whereNumber('techLog')
        ->name('admin.logbook.show');
    Route::patch('/tools/logbook/{techLog}', [AdminLogbookController::class, 'update'])
        ->whereNumber('techLog')
        ->name('admin.logbook.update');
    Route::patch('/tools/logbook/{techLog}/status', [AdminLogbookController::class, 'updateStatus'])
        ->whereNumber('techLog')
        ->name('admin.logbook.status');
    Route::post('/tools/logbook/{techLog}/promote', [AdminLogbookController::class, 'promote'])
        ->whereNumber('techLog')
        ->name('admin.logbook.promote');
    Route::delete('/tools/logbook/{techLog}', [AdminLogbookController::class, 'destroy'])
        ->whereNumber('techLog')
        ->name('admin.logbook.destroy');

    // Documentation Manager (Admin)
    Route::get('/tools/docs', [DocPageController::class, 'index'])->name('admin.docs.index');
    Route::get('/tools/docs/create', [DocPageController::class, 'create'])->name('admin.docs.create');
    Route::post('/tools/docs', [DocPageController::class, 'store'])->name('admin.docs.store');
    Route::get('/tools/docs/images', [DocImageController::class, 'index'])->name('admin.docs.images.index');
    Route::post('/tools/docs/images', [DocImageController::class, 'store'])->name('admin.docs.images.store');
    Route::delete('/tools/docs/images/{docImage}', [DocImageController::class, 'destroy'])
        ->whereNumber('docImage')
        ->name('admin.docs.images.destroy');
    Route::get('/tools/docs/{docPage}/edit', [DocPageController::class, 'edit'])
        ->whereNumber('docPage')
        ->name('admin.docs.edit');
    Route::patch('/tools/docs/{docPage}', [DocPageController::class, 'update'])
        ->whereNumber('docPage')
        ->name('admin.docs.update');
    Route::post('/tools/docs/{docPage}/reorder', [DocPageController::class, 'reorder'])
        ->whereNumber('docPage')
        ->name('admin.docs.reorder');
    Route::delete('/tools/docs/{docPage}', [DocPageController::class, 'destroy'])
        ->whereNumber('docPage')
        ->name('admin.docs.destroy');

    // Legacy admin view.php URL redirect (preserves links in existing alert emails)
    Route::get('/tools/logbook/view.php', function (Request $request) {
        $id = max(0, (int) $request->query('id', 0));
        if ($id <= 0) {
            return redirect()->route('admin.logbook.index');
        }

        return redirect()->route('admin.logbook.show', array_filter([
            'techLog' => $id,
            'from' => $request->query('from'),
        ]), 301);
    });
});

// -------------------------------------------------------------------------
// Public Documentation
// -------------------------------------------------------------------------
Route::get('/docs', [DocsController::class, 'index'])->name('docs.index');
Route::get('/docs/{path}', [DocsController::class, 'show'])
    ->where('path', '[A-Za-z0-9/_-]+')
    ->name('docs.show');

// -------------------------------------------------------------------------
// Public Tech Team Logbook
// -------------------------------------------------------------------------
Route::post('/logbook/unlock', [LogbookController::class, 'unlock'])
    ->middleware('throttle:logbook-unlock')
    ->name('logbook.unlock');

Route::middleware(EnsureLogbookAccess::class)->group(function (): void {
    Route::get('/logbook', [LogbookController::class, 'index'])->name('logbook.index');
    Route::post('/logbook', [LogbookController::class, 'store'])
        ->middleware('throttle:logbook-submit')
        ->name('logbook.store');
    Route::get('/logbook/history', [LogbookController::class, 'history'])->name('logbook.history');
    Route::get('/logbook/{techLog}', [LogbookController::class, 'show'])
        ->whereNumber('techLog')
        ->name('logbook.show');
    Route::get('/logbook/{location}/{role?}', [LogbookController::class, 'index'])
        ->where([
            'location' => '[A-Za-z0-9_-]+',
            'role' => '[A-Za-z0-9_-]+',
        ])
        ->name('logbook.deep-link');
});

// -------------------------------------------------------------------------
// Public Redirect Shortlink Resolver
// -------------------------------------------------------------------------
Route::get('/redirect/{slug?}', [RedirectResolverController::class, 'resolve'])
    ->where('slug', '.*')
    ->name('redirect.resolve');

// -------------------------------------------------------------------------
// Public Embeddable Worship Services Gallery
// -------------------------------------------------------------------------
Route::get('/embed/recent-worship-services', [WorshipServicesGalleryController::class, 'index'])
    ->name('embed.worship-services');

// -------------------------------------------------------------------------
// Realm / Mailchimp Phone Sanitizer Utility
// -------------------------------------------------------------------------
Route::get('/mailchimp/sanitize-realm-export', [MailchimpSanitizerController::class, 'show'])
    ->name('mailchimp.sanitizer');
Route::post('/mailchimp/sanitize-realm-export', [MailchimpSanitizerController::class, 'process'])
    ->name('mailchimp.sanitizer.process');

// -------------------------------------------------------------------------
// Legacy .php URL Compatibility Redirects
// -------------------------------------------------------------------------
Route::redirect('/login.php', '/login', 301);

Route::get('/logbook/history.php', function (Request $request) {
    return redirect()->route('logbook.history', $request->query(), 301);
});

Route::get('/logbook/view.php', function (Request $request) {
    $id = max(0, (int) $request->query('id', 0));
    if ($id <= 0) {
        return redirect()->route('logbook.index');
    }

    return redirect()->route('logbook.show', array_filter([
        'techLog' => $id,
        'from' => $request->query('from'),
        'pin' => $request->query('pin'),
        'code' => $request->query('code'),
    ]), 301);
});

Route::get('/mailchimp/sanitize-realm-export.php', fn () => redirect()->route('mailchimp.sanitizer', [], 301));
Route::post('/mailchimp/sanitize-realm-export.php', [MailchimpSanitizerController::class, 'process']);
