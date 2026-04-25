<?php

use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Return a clean JSON 404 when a model is not found via findOrFail
        $exceptions->render(function (ModelNotFoundException $e, $request) {
            if ($request->expectsJson()) {
                $model = class_basename($e->getModel());
                $ids   = implode(', ', $e->getIds());

                return new JsonResponse([
                    'message' => "{$model} with id [{$ids}] not found.",
                    'error'   => 'not_found',
                ], JsonResponse::HTTP_NOT_FOUND);
            }
        });

        // Return a clean JSON 404 for any other not-found HTTP exception
        $exceptions->render(function (NotFoundHttpException $e, $request) {
            if ($request->expectsJson()) {
                $previous = $e->getPrevious();

                // If wrapping a ModelNotFoundException, delegate to the message above
                if ($previous instanceof ModelNotFoundException) {
                    $model = class_basename($previous->getModel());
                    $ids   = implode(', ', $previous->getIds());

                    return new JsonResponse([
                        'message' => "{$model} with id [{$ids}] not found.",
                        'error'   => 'not_found',
                    ], JsonResponse::HTTP_NOT_FOUND);
                }

                return new JsonResponse([
                    'message' => 'The requested resource was not found.',
                    'error'   => 'not_found',
                ], JsonResponse::HTTP_NOT_FOUND);
            }
        });
    })->create();
