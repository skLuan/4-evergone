<?php

use App\Http\Middleware\HandleRedirects;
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
        $middleware->append(HandleRedirects::class);

        // Staging vive dentro del public_html de otro sitio (ADR-0022): sin esto también respondería
        // como dominio-principal/carpeta. Se acepta el dominio de APP_URL, con y sin www, y sus
        // subdominios. Laravel lo omite en local y en las pruebas.
        $middleware->trustHosts(at: fn (): array => [
            '^(.+\.)?'.preg_quote(preg_replace('/^www\./', '', (string) parse_url(config('app.url'), PHP_URL_HOST))).'$',
        ], subdomains: false);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
