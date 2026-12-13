<?php

use App\Http\Middleware\CheckRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'Role' => CheckRole::class,
        ]);
        $middleware->validateCsrfTokens(except: [
            'auth/neon/exchange',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if ($exception->getStatusCode() !== 409) {
                return null;
            }

            if ($request->is('api/*') || $request->expectsJson()) {
                return null;
            }

            if ($request->isMethod('GET') || $request->isMethod('HEAD')) {
                return null;
            }

            $message = filled($exception->getMessage())
                ? $exception->getMessage()
                : 'Perubahan tidak dapat diproses karena konflik status data.';

            return redirect()
                ->back()
                ->withInput($request->except(['password', 'password_confirmation', 'current_password']))
                ->with('error', $message);
        });
    })->create();
