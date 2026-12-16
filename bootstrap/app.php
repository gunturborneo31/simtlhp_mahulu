<?php

use App\Http\Middleware\EnsureUserHasRole;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;
use Illuminate\Support\Uri;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
        ]);

        $middleware->redirectGuestsTo(fn () => route('login'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Kiriman melebihi post_max_size PHP: isinya sudah dibuang PHP dan session belum dimulai
        // (pengecekan terjadi di middleware global), jadi pesan dibawa lewat query string ke halaman asal.
        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            if ($request->expectsJson()) {
                return null;
            }

            $asal = Uri::of((string) $request->headers->get('referer'));
            if ($asal->host() !== $request->getHost()) {
                $asal = Uri::of(url('/dashboard'));
            }

            return redirect()->to((string) $asal->withQuery(['kiriman' => 'terlalu-besar']));
        });
    })->create();
