<?php

use App\Http\Controllers\Admin\AdminController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\MemberController;
use App\Http\Controllers\Admin\MovieController;
use App\Http\Controllers\Admin\PaymentMethodController;
use App\Http\Controllers\Api\MovieApiController;
use App\Http\Controllers\Api\PaymentApiController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\IntegrationController;
use Illuminate\Support\Facades\Route;

// Public, read-only storefront API (no secrets are ever returned).
Route::prefix('api')->middleware('throttle:60,1')->group(function () {
    Route::get('payment-methods', [PaymentApiController::class, 'index']);
    Route::get('payment-methods/{id}/instructions', [PaymentApiController::class, 'instructions'])->whereNumber('id');
    Route::get('genres', [MovieApiController::class, 'genres']);
    Route::get('movies', [MovieApiController::class, 'index']);
    Route::get('movies/{slug}', [MovieApiController::class, 'show'])->where('slug', '[A-Za-z0-9_-]+');
});

Route::middleware('guest:admin')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:10,1');
});

Route::middleware('auth:admin')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');
    Route::get('/integration', IntegrationController::class)->name('integration');
    Route::post('/integration/preview', [IntegrationController::class, 'preview'])->name('integration.preview');
    Route::post('/integration/import', [IntegrationController::class, 'import'])->name('integration.import');

    Route::get('members/{member}/coins', [MemberController::class, 'coins'])->name('members.coins');
    Route::post('members/{member}/coins', [MemberController::class, 'adjust'])->name('members.adjust');
    Route::post('members/{member}/ban', [MemberController::class, 'toggleBan'])->name('members.ban');

    Route::post('payment-methods/{payment_method}/toggle', [PaymentMethodController::class, 'toggle'])->name('payment-methods.toggle');
    Route::resource('payment-methods', PaymentMethodController::class)->except('show');

    foreach ([
        'admins' => AdminController::class,
        'genres' => CategoryController::class,
        'movies' => MovieController::class,
        'members' => MemberController::class,
    ] as $uri => $controller) {
        Route::resource($uri, $controller)->except('show');
    }
});
