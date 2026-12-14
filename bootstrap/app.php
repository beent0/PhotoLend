<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->throttleApi(); // uses the 'api' limiter in AppServiceProvider

        // Visitante sem sessão vai para o login
        $middleware->redirectGuestsTo(fn (Request $request) => route('login'));

        // Quem já tem sessão e abre o login ou o registo vai para o painel
        $middleware->redirectUsersTo(fn (Request $request) => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // A form bigger than post_max_size (e.g. many photos at once): back to the form with a message
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if (! $request->is('api/*') && ! $request->expectsJson()) {
                return back()->with('error', 'As imagens enviadas de uma vez são demasiado grandes. Envie menos de cada vez (até 8 MB no total).');
            }
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
