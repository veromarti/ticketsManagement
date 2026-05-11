<?php

use App\Support\ApiResponse;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use App\Services\DiscordNotifier;
use Sentry\Laravel\Integration;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->api(append: [
            \App\Http\Middleware\LogApiRequest::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        Integration::handles($exceptions);
        $exceptions->report(function (Throwable $e) {
            try {
                app(DiscordNotifier::class)->notifyException($e, request());
            } catch (Throwable $ignored) {
                // No rompemos la app si Discord falla
            }
        });


        $exceptions->render(function (Throwable $e, Request $request) {
            // Solo manejamos rutas /api/*. El resto sigue su flujo normal.
            if (! $request->is('api/*')) {
                return null;
            }

            // 422 — Errores de validación
            if ($e instanceof ValidationException) {
                return ApiResponse::error(
                    message: 'Invalid data',
                    errors:  $e->errors(),
                    status:  422,
                );
            }

            // 401 — Sin autenticar
            if ($e instanceof AuthenticationException) {
                return ApiResponse::error(
                    message: 'Unauthenticated',
                    status:  401,
                );
            }

            // 403 — Sin permisos
            if ($e instanceof AuthorizationException) {
                return ApiResponse::error(
                    message: 'Missing permissions',
                    status:  403,
                );
            }

            // 404 — Modelo no encontrado (route model binding)
            if ($e instanceof ModelNotFoundException ||
                ($e instanceof NotFoundHttpException && $e->getPrevious() instanceof ModelNotFoundException)) {

                $modelException = $e instanceof ModelNotFoundException ? $e : $e->getPrevious();
                $model = class_basename($modelException->getModel());

                return ApiResponse::error(
                    message: "{$model} not found",
                    status:  404,
                );
            }

            // 404 — Ruta no existe (sin modelo asociado)
            if ($e instanceof NotFoundHttpException) {
                return ApiResponse::error(
                    message: 'Route not found',
                    status:  404,
                );
            }

            // 405 — Método no permitido (ej: PUT en una ruta que solo acepta GET)
            if ($e instanceof MethodNotAllowedHttpException) {
                return ApiResponse::error(
                    message: 'Invalid HTTP Method',
                    status:  405,
                );
            }

            // 429 — Rate limit excedido (lo usaremos en Fase 8)
            if ($e instanceof ThrottleRequestsException) {

                try {
                    app(DiscordNotifier::class)->notifyRateLimit($request);
                } catch (Throwable $ignored) {}

                return ApiResponse::error(
                    message: 'Requests limit reached',
                    status:  429,
                );
            }

            // Otras excepciones HTTP genéricas (400, 403 manual, etc.)
            if ($e instanceof HttpException) {
                return ApiResponse::error(
                    message: $e->getMessage() ?: 'HTTP Error',
                    status:  $e->getStatusCode(),
                );
            }

            // 500 — Cualquier otra excepción (errores inesperados)
            if (config('app.debug')) {
                return ApiResponse::error(
                    message: $e->getMessage(),
                    errors: [
                        'exception' => class_basename($e),
                        'file'      => $e->getFile() . ':' . $e->getLine(),
                        'trace'     => collect($e->getTrace())->take(5)->toArray(),
                    ],
                    status: 500,
                );
            }

            return ApiResponse::error(
                message: 'Server error',
                status:  500,
            );
        });
    })->create();