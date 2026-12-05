<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontFlash(['token']);

        $exceptions->render(function (HttpException $exception, Request $request): ?RedirectResponse {
            if (! $request->routeIs('login.store') || $request->expectsJson()
                || ! ($exception->getPrevious() instanceof TokenMismatchException)) {
                return null;
            }

            return redirect()->route('login')->withErrors([
                'employee_id' => 'ログイン画面の有効期限が切れました。もう一度入力してください。',
            ]);
        });
    })->create();
