<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn () => route('public.home'));
        $middleware->alias(['admin'=>\App\Http\Middleware\RequireAdmin::class,'family'=>\App\Http\Middleware\RequireFamilyUser::class,'finance'=>\App\Http\Middleware\RequireFinanceUser::class]);
        $middleware->web(append:[\App\Http\Middleware\RequireActiveAccount::class]);
        $middleware->prepend(\App\Http\Middleware\AuditRequest::class);
        $middleware->append(\App\Http\Middleware\PublicUrlScheme::class);
        // Honor TLS termination from explicitly trusted proxies; do not trust a forwarded Host.
        $middleware->trustProxies(headers: \Illuminate\Http\Request::HEADER_X_FORWARDED_FOR |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PORT | \Illuminate\Http\Request::HEADER_X_FORWARDED_PROTO |
            \Illuminate\Http\Request::HEADER_X_FORWARDED_PREFIX);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->render(function (\Throwable $error, \Illuminate\Http\Request $request) {
            if ($request->is('api/v1/*')) {
                $status = $error instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface
                    ? $error->getStatusCode() : 500;
                return \App\Http\Controllers\IntegrationReadController::error($status);
            }
        });
    })->create();
