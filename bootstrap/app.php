<?php

use App\Exceptions\BusinessException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\JsonResponse;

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
        $exceptions->render(function (BusinessException $e, $request): JsonResponse {
            return new JsonResponse([
                'type' => 'https://academia.local/errors/'.$e->errorCode,
                'title' => $e->errorCode,
                'status' => $e->status,
                'detail' => $e->getMessage(),
            ], $e->status, ['Content-Type' => 'application/problem+json']);
        });
    })->create();
