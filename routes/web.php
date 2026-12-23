<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\ClientApplicationController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MovieController;
use App\Http\Controllers\Admin\MovieWorkflowController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Api\AdminApiController;
use App\Http\Controllers\Api\MediaRefreshApiController;
use App\Http\Controllers\Api\MovieApiController;
use App\Http\Controllers\Api\PaymentApiController;
use App\Http\Controllers\Api\PublicSeriesApiController;
use App\Http\Controllers\Api\SeriesJeenApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\CatalogController;
use App\Http\Controllers\IntegrationController;
use App\Http\Controllers\MemberAuthController;
use App\Http\Controllers\MemberPasswordController;
use App\Http\Controllers\MembershipController;
use App\Http\Controllers\ViewerLibraryController;
use App\Http\Controllers\WatchController;
use App\Http\Controllers\Admin\SubscriptionPaymentController;
use App\Http\Controllers\Admin\TwoFactorController;
use App\Http\Controllers\Admin\LoginAuditController;
use App\Http\Controllers\Admin\PlaybackIssueController;
use Illuminate\Support\Facades\Route;

// Public, read-only storefront API (no secrets are ever returned).
Route::get('/browse', [CatalogController::class, 'index'])->name('catalog.index');

Route::prefix('api')->middleware('throttle:60,1')->group(function () {
    Route::get('payment-methods', [PaymentApiController::class, 'index']);
    Route::get('payment-methods/{id}/instructions', [PaymentApiController::class, 'instructions'])->whereNumber('id');
    Route::get('genres', [MovieApiController::class, 'genres']);
    Route::get('movies', [MovieApiController::class, 'index']);
    Route::get('movies/{slug}', [MovieApiController::class, 'show'])->where('slug', '[A-Za-z0-9_-]+');

    // Server-side SeriesJeen V2 proxy. The upstream API key never leaves this server.
    Route::get('platforms', [SeriesJeenApiController::class, 'platforms']);
    Route::get('platforms/{platformId}/dramas', [SeriesJeenApiController::class, 'dramas'])->whereNumber('platformId');
    Route::get('dramas/{dramaId}', [SeriesJeenApiController::class, 'drama'])->whereNumber('dramaId');

    // Legacy public data-provider API. Draft and archived items stay private.
    Route::get('public/home', [PublicSeriesApiController::class, 'home']);
    Route::get('public/platforms', [PublicSeriesApiController::class, 'platforms']);
    Route::get('public/categories', [PublicSeriesApiController::class, 'categories']);
    Route::get('public/series', [PublicSeriesApiController::class, 'series']);
    Route::get('public/search', [PublicSeriesApiController::class, 'series']);
    Route::get('public/series/{id}', [PublicSeriesApiController::class, 'show'])->whereNumber('id');
    Route::get('public/series/{id}/episodes', [PublicSeriesApiController::class, 'episodes'])->whereNumber('id');
    Route::post('public/series/{id}/refresh-poster', [PublicSeriesApiController::class, 'refreshPoster'])->whereNumber('id');

    // CORS preflight is intentionally keyless; the actual v1 request is authenticated below.
    Route::options('v1/public/{any}', fn () => response()->noContent()
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key')
        ->header('Access-Control-Allow-Methods', 'GET, POST, OPTIONS'))->where('any', '.*');

    // Versioned client API. Each client website must use its own issued key.
    Route::prefix('v1/public')->middleware('client.api')->group(function () {
        Route::get('home', [PublicSeriesApiController::class, 'home']);
        Route::get('platforms', [PublicSeriesApiController::class, 'platforms']);
        Route::get('categories', [PublicSeriesApiController::class, 'categories']);
        Route::get('series', [PublicSeriesApiController::class, 'series']);
        Route::get('search', [PublicSeriesApiController::class, 'series']);
        Route::get('series/{id}', [PublicSeriesApiController::class, 'show'])->whereNumber('id');
        Route::get('series/{id}/episodes', [PublicSeriesApiController::class, 'episodes'])->whereNumber('id');
        Route::post('series/{id}/refresh-poster', [PublicSeriesApiController::class, 'refreshPoster'])->whereNumber('id');
    });

    Route::middleware(['auth:member', 'membership.active'])->group(function () {
        Route::get('dramas/{dramaId}', [SeriesJeenApiController::class, 'drama'])->whereNumber('dramaId');
        Route::get('dramas/{dramaId}/episodes', [SeriesJeenApiController::class, 'episodes'])->whereNumber('dramaId');
    });

    Route::middleware(['auth:member', 'membership.active', 'throttle:30,1'])->group(function () {
        Route::post('public/episodes/{id}/play', [PublicSeriesApiController::class, 'play'])->whereNumber('id');
        Route::post('v1/public/episodes/{id}/play', [PublicSeriesApiController::class, 'play'])->whereNumber('id');
    });

    Route::options('{any}', fn () => response()->noContent()
        ->header('Access-Control-Allow-Origin', '*')
        ->header('Access-Control-Allow-Headers', 'Content-Type, Authorization, X-API-Key')
        ->header('Access-Control-Allow-Methods', 'GET, POST, PUT, DELETE, OPTIONS'))->where('any', '.*');
});

// Admin sync and management API. It uses the existing admin session guard.
Route::prefix('api')->middleware(['auth:admin', 'admin.role:owner', 'throttle:120,1'])->group(function () {
    Route::get('admin/health', [AdminApiController::class, 'health']);
    Route::post('admin/platforms/sync', [SeriesJeenApiController::class, 'syncPlatforms']);
    Route::post('admin/dramas/sync', [SeriesJeenApiController::class, 'syncDramas']);
    Route::get('admin/movies', [AdminApiController::class, 'movies']);
    Route::post('admin/movies', [AdminApiController::class, 'storeMovie']);
    Route::put('admin/movies/{id}', [AdminApiController::class, 'updateMovie'])->whereNumber('id');
    Route::delete('admin/movies/{id}', [AdminApiController::class, 'destroyMovie'])->whereNumber('id');
    Route::post('admin/movies/{id}/refresh-media', MediaRefreshApiController::class)->whereNumber('id');
    Route::get('admin/bank-accounts', [AdminApiController::class, 'bankAccounts']);
    Route::post('admin/bank-accounts', [AdminApiController::class, 'storeBankAccount']);
    Route::put('admin/bank-accounts/{id}', [AdminApiController::class, 'updateBankAccount'])->whereNumber('id');
    Route::delete('admin/bank-accounts/{id}', [AdminApiController::class, 'destroyBankAccount'])->whereNumber('id');
});

Route::middleware('guest:member')->group(function () {
    Route::get('/member/login', [MemberAuthController::class, 'showLogin'])->name('member.login');
    Route::post('/member/login', [MemberAuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/member/register', [MemberAuthController::class, 'showRegister'])->name('member.register');
    Route::post('/member/register', [MemberAuthController::class, 'register'])->middleware('throttle:5,1');
    Route::get('/member/password/forgot', [MemberPasswordController::class, 'requestForm'])->name('member.password.request');
    Route::post('/member/password/email', [MemberPasswordController::class, 'sendResetLink'])->middleware('throttle:3,1')->name('member.password.email');
    Route::get('/member/password/reset/{token}', [MemberPasswordController::class, 'resetForm'])->name('member.password.reset');
    Route::post('/member/password/reset', [MemberPasswordController::class, 'reset'])->middleware('throttle:5,1')->name('member.password.update');
});

Route::post('/member/logout', [MemberAuthController::class, 'logout'])
    ->middleware('auth:member')->name('member.logout');

Route::middleware('auth:member')->group(function () {
    Route::get('/membership', [MembershipController::class, 'show'])->name('membership.show');
    Route::post('/membership/payments', [MembershipController::class, 'submitPayment'])
        ->middleware('throttle:5,1')->name('membership.payments.store');
    Route::get('/membership/payments/{id}/proof', [MembershipController::class, 'proof'])
        ->whereNumber('id')->name('membership.payments.proof');

    Route::middleware('membership.active')->group(function () {
        Route::get('/watch/{slug}', [WatchController::class, 'show'])
            ->where('slug', '[A-Za-z0-9_-]+')->name('watch');
        Route::get('/member/favorites', [ViewerLibraryController::class, 'favorites'])->name('member.favorites');
        Route::get('/member/continue', [ViewerLibraryController::class, 'continueWatching'])->name('member.continue');
        Route::post('/member/movies/{id}/favorite', [ViewerLibraryController::class, 'toggleFavorite'])
            ->whereNumber('id')->name('member.favorite');
        Route::post('/member/movies/{id}/progress', [ViewerLibraryController::class, 'saveProgress'])
            ->whereNumber('id')->middleware('throttle:30,1')->name('member.progress');
        Route::post('/member/movies/{id}/playback-issues', [ViewerLibraryController::class, 'reportPlaybackIssue'])
            ->whereNumber('id')->middleware('throttle:10,1')->name('member.playback-issues.store');
    });
});

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
    Route::get('/admin/two-factor/challenge', [TwoFactorController::class, 'challenge'])->name('admin.two-factor.challenge');
    Route::post('/admin/two-factor/challenge', [TwoFactorController::class, 'verifyChallenge'])->middleware('throttle:5,1');
});

Route::middleware('auth:admin')->group(function () {
    Route::get('/admin/security/login-history', [LoginAuditController::class, 'index'])->middleware('admin.role:owner')->name('admin.login-audits.index');
    Route::get('/admin/media-issues', [PlaybackIssueController::class, 'index'])->middleware('admin.role:owner,content_manager')->name('media-issues.index');
    Route::post('/admin/media-issues/{id}/resolve', [PlaybackIssueController::class, 'resolve'])
        ->whereNumber('id')->middleware('admin.role:owner,content_manager')->name('media-issues.resolve');
    Route::get('/admin/security/two-factor', [TwoFactorController::class, 'setup'])->name('admin.two-factor.setup');
    Route::post('/admin/security/two-factor', [TwoFactorController::class, 'enable'])->name('admin.two-factor.enable');
    Route::delete('/admin/security/two-factor', [TwoFactorController::class, 'disable'])->name('admin.two-factor.disable');
    Route::get('/admin/subscription-payments', [SubscriptionPaymentController::class, 'index'])->middleware('admin.role:owner,billing_manager')->name('subscription-payments.index');
    Route::get('/admin/subscription-payments/{id}/proof', [SubscriptionPaymentController::class, 'proof'])
        ->whereNumber('id')->middleware('admin.role:owner,billing_manager')->name('subscription-payments.proof');
    Route::post('/admin/subscription-payments/{id}/review', [SubscriptionPaymentController::class, 'review'])
        ->whereNumber('id')->middleware('admin.role:owner,billing_manager')->name('subscription-payments.review');
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/integration', IntegrationController::class)->middleware('admin.role:owner,content_manager')->name('integration');
    Route::post('/integration/preview', [IntegrationController::class, 'preview'])->middleware('admin.role:owner,content_manager')->name('integration.preview');
    Route::post('/integration/import', [IntegrationController::class, 'import'])->middleware('admin.role:owner,content_manager')->name('integration.import');

    Route::middleware('admin.role:owner')->group(function () {
        Route::get('/api-clients', [ClientApplicationController::class, 'index'])->name('api-clients.index');
        Route::get('/api-clients/create', [ClientApplicationController::class, 'create'])->name('api-clients.create');
        Route::post('/api-clients', [ClientApplicationController::class, 'store'])->name('api-clients.store');
        Route::post('/api-clients/{id}/rotate', [ClientApplicationController::class, 'rotate'])->name('api-clients.rotate')->whereNumber('id');
        Route::post('/api-clients/{id}/toggle', [ClientApplicationController::class, 'toggle'])->name('api-clients.toggle')->whereNumber('id');
        Route::post('/api-clients/keys/{id}/revoke', [ClientApplicationController::class, 'revokeKey'])->name('api-clients.keys.revoke')->whereNumber('id');
    });

    Route::post('movies/bulk-publish', [MovieWorkflowController::class, 'bulkPublish'])->middleware('admin.role:owner,content_manager')->name('movies.bulk-publish');
    Route::post('movies/{id}/refresh-media', [MovieWorkflowController::class, 'refreshMedia'])->middleware('admin.role:owner,content_manager')->name('movies.refresh-media')->whereNumber('id');

    Route::get('members/{member}/coins', [MemberController::class, 'coins'])->middleware('admin.role:owner,billing_manager')->name('members.coins');
    Route::post('members/{member}/coins', [MemberController::class, 'adjust'])->middleware('admin.role:owner,billing_manager')->name('members.adjust');
    Route::post('members/{member}/ban', [MemberController::class, 'toggleBan'])->middleware('admin.role:owner')->name('members.ban');

    Route::middleware('admin.role:owner,billing_manager')->group(function () {
        Route::post('payment-methods/{payment_method}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
        Route::resource('payment-methods', PaymentMethodController::class)->except('show');
    });

    foreach ([
        'genres' => CategoryController::class,
        'movies' => MovieController::class,
    ] as $uri => $controller) {
        Route::middleware('admin.role:owner,content_manager')->resource($uri, $controller)->except('show');
    }
    Route::middleware('admin.role:owner')->resource('admins', AdminController::class)->except('show');
    Route::middleware('admin.role:owner,billing_manager')->resource('members', MemberController::class)->except('show');
});
