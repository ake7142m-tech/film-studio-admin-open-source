<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\ClientApiKeyMiddleware;
use App\Http\Middleware\RequireActiveMembership;
use App\Http\Middleware\RequireAdminRole;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('member/*') || $request->is('watch/*')
            ? route('member.login')
            : route_path('login'));
        $middleware->redirectUsersTo(fn (Request $request) => $request->user('member')
            ? route('membership.show')
            : route_path('dashboard'));
        $middleware->alias([
            'client.api' => ClientApiKeyMiddleware::class,
            'membership.active' => RequireActiveMembership::class,
            'admin.role' => RequireAdminRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
