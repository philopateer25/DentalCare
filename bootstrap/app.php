<?php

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
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            \App\Http\Middleware\SecurityHeaders::class,
            \App\Http\Middleware\SetLocale::class,
            \App\Http\Middleware\HandleInertiaRequests::class,
            \App\Http\Middleware\CheckLicenseStatus::class,
        ]);
        $middleware->redirectGuestsTo(fn () => route('filament.admin.auth.login'));
        $middleware->alias([
            'feature' => \App\Http\Middleware\RequireFeature::class,
            'onboarding' => \App\Http\Middleware\EnsureOnboardingIsCompleted::class,
        ]);
        $middleware->trustProxies(at: '*');
        $middleware->validateCsrfTokens(except: [
            'api/*',
            'onboarding/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->respond(function ($response, \Throwable $exception, Request $request) {
            if (! method_exists($response, 'getStatusCode')) {
                return $response;
            }

            $status = $response->getStatusCode();

            if (! app()->environment('local', 'testing') && in_array($status, [403, 404, 419, 500])) {
                if ($request->header('X-Inertia')) {
                    return \Inertia\Inertia::render('Error', [
                        'status' => $status,
                    ])->toResponse($request)->setStatusCode($status);
                }
            }

            return $response;
        });
    })->create();
