<?php

use App\Http\Middleware\CheckActiveUser;
use App\Http\Middleware\CheckPermission;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

/*
|--------------------------------------------------------------------------
| Laravel 12 Application Bootstrap
|--------------------------------------------------------------------------
|
| Laravel 12 uses a fluent bootstrap/app.php instead of app/Http/Kernel.php.
| Middleware aliases are registered here and referenced by string in routes.
|
| WHY 'active.user' as a separate middleware alias (not built into 'auth'):
| Laravel's auth middleware only validates the session/token. Account status
| is a separate business concern. Decoupling them means we can later add
| other status checks (e.g. 'password.expired') without touching auth logic.
|
*/

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {

        // Global middleware applied to every web request
        $middleware->web(append: [
            // Add any global web middleware here if needed
        ]);

        // Named middleware aliases for use in routes
        $middleware->alias([
            'active.user' => CheckActiveUser::class,
            'permission'  => CheckPermission::class,
        ]);

        // Middleware groups
        $middleware->group('auth.full', [
            'auth',
            'active.user',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        //
    })
    ->create();