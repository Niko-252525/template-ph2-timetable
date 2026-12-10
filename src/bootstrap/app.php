<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // ログイン中の人が guest 専用の画面（/login・/register）を開いたときの行き先
        $middleware->redirectUsersTo('/entries');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
