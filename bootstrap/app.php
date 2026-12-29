<?php

use App\Http\Middleware\ApiToken;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RequireRole;
use App\Http\Middleware\ResolveCandidatePortal;
use App\Http\Middleware\ResolvePortal;
use App\Http\Middleware\ResolvePublicTenant;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SetLocale::class, HandleInertiaRequests::class]);
        $middleware->encryptCookies(except: ['th_tz']);

        $middleware->alias([
            'tenant' => ResolveTenant::class,
            'public.tenant' => ResolvePublicTenant::class,
            'portal' => ResolvePortal::class,
            'candidate.portal' => ResolveCandidatePortal::class,
            'role' => RequireRole::class,
            'api.token' => ApiToken::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Format d'erreur homogène pour l'API : {"error": {"code", "message", "details"}}
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            if ($e instanceof ValidationException) {
                return response()->json(['error' => ['code' => 'validation_failed', 'message' => 'Données invalides.', 'details' => $e->errors()]], 422);
            }
            if ($e instanceof ModelNotFoundException) {
                return response()->json(['error' => ['code' => 'not_found', 'message' => 'Ressource introuvable.']], 404);
            }
            if ($e instanceof AuthenticationException) {
                return response()->json(['error' => ['code' => 'unauthenticated', 'message' => 'Authentification requise.']], 401);
            }
            if ($e instanceof HttpExceptionInterface) {
                return response()->json(['error' => ['code' => 'http_'.$e->getStatusCode(), 'message' => $e->getMessage() ?: 'Erreur.']], $e->getStatusCode(), $e->getHeaders());
            }

            return response()->json(['error' => ['code' => 'server_error', 'message' => config('app.debug') ? $e->getMessage() : 'Erreur interne.']], 500);
        });
    })->create();
