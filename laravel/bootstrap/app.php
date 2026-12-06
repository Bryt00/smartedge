<?php

declare(strict_types=1);

if (! function_exists('mb_strcut')) {
    function mb_strcut(string $string, int $start, ?int $length = null, ?string $encoding = null): string
    {
        return mb_substr($string, $start, $length, $encoding);
    }
}

if (! function_exists('mb_strimwidth')) {
    function mb_strimwidth(string $string, int $start, int $width, string $trim_marker = '', ?string $encoding = null): string {
        return (strlen($string) > $width)
            ? substr($string, $start, max(0, $width - strlen($trim_marker))) . $trim_marker
            : substr($string, $start, $width);
    }
}

use App\Http\Middleware\PortalRoleMiddleware;
use App\Http\Middleware\SecurityHeadersMiddleware;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    // Listeners are wired explicitly in AppServiceProvider; leaving automatic
    // discovery on would register each listener twice and duplicate emails/SMS.
    ->withEvents(discover: false)
    ->withMiddleware(function (Middleware $middleware): void {
        // Trusted reverse proxies are configured in config/trustedproxy.php
        // (TRUSTED_PROXIES env var) and read by TrustProxies at request time.
        $middleware->web(append: [
            \App\Http\Middleware\HandleInertiaRequests::class,
        ]);
        $middleware->append(SecurityHeadersMiddleware::class);
        $middleware->validateCsrfTokens(except: [
            'api/momo/callback',
        ]);
        $middleware->alias([
            'portal.auth' => PortalRoleMiddleware::class,
            'portal.role' => PortalRoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
