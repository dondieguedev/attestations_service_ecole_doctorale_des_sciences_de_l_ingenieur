<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use App\Http\Middleware\EnsureSingleSession;
use App\Http\Middleware\RedirectGuestsWithFrenchMessage;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));
        $middleware->appendToGroup('auth', EnsureSingleSession::class);
        $middleware->appendToGroup('auth', RedirectGuestsWithFrenchMessage::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (Throwable $exception, Request $request) {
            if ($request->expectsJson() || ! $exception instanceof HttpExceptionInterface) {
                return null;
            }

            $code = $exception->getStatusCode();
            $vue = view()->exists("errors.$code") ? "errors.$code" : 'errors.error';

            return response()->view($vue, ['exception' => $exception], $code);
        });
    })->create();
