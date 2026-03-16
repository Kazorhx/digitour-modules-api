<?php

use App\Http\Controllers\BaseApiController;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Middleware\HandleCors;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
        apiPrefix: 'obi/api'
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(HandleCors::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request) {
            return $request->is('obi/api/*');
        });

        $exceptions->renderable(function (AuthenticationException $e, Request $request) {
            return app(BaseApiController::class)->error(
                'No autenticado',
                401
            );
        });

        $exceptions->renderable(function (NotFoundHttpException $e, Request $request) {
            return app(BaseApiController::class)->error(
                'Recurso no encontrado',
                404
            );
        });

        $exceptions->renderable(function (ValidationException $e, Request $request) {
            return app(BaseApiController::class)->error(
                'Errores de validación',
                422
            );
        });

        $exceptions->renderable(function (Throwable $e, Request $request) {
            if (! $request->is('obi/api/*')) {
                return null;
            }

            $message = app()->isProduction()
                ? 'Error interno del servidor'
                : $e->getMessage();

            return app(BaseApiController::class)->error(
                $message,
                500
            );
        });
    })
    ->create();
