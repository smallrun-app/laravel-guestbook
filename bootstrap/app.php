<?php

use App\Http\Middleware\PrepareApp;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php')
    ->withMiddleware(function (Middleware $middleware): void {
        // TLS ends in front of the app, so the scheme comes from the proxy.
        $middleware->trustProxies(at: '*', headers: Request::HEADER_X_FORWARDED_PROTO);
        $middleware->append(PrepareApp::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })
    ->create();
