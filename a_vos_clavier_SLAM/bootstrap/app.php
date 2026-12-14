<?php

use App\Http\Middleware\ForceJsonResponse;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // En premier : les requêtes /api sont traitées comme des requêtes JSON
        $middleware->prepend(ForceJsonResponse::class);

        // Alias des middlewares de Spatie (rôles et permissions)
        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        // Une personne déjà connectée qui ouvre /login ou /register retourne à
        // l'accueil (sinon Laravel l'envoie sur la route nommée « dashboard »)
        $middleware->redirectUsersTo('/');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Cahier des charges : une connexion ou une inscription refusée répond
        // 401 Unauthorized (Fortify répondrait 422 par défaut).
        $exceptions->render(function (ValidationException $e, Request $request) {
            if ($e->status === 422 && $request->routeIs('login.store', 'register.store')) {
                return response()->json([
                    'message' => $e->getMessage(),
                    'errors' => $e->errors(),
                ], 401);
            }
        });
    })->create();
