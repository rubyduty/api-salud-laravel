<?php

use App\Http\Middleware\SoloMedicos;
use App\Http\Middleware\VerificarToken;
use App\Http\Respuestas\RespuestaApi;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'token' => VerificarToken::class,
            'medico' => SoloMedicos::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // Cualquier error que llegue fuera de los controladores (ruta inexistente, método no permitido…)
        // también responde con la estructura JSON unificada en /api/*
        $exceptions->render(function (\Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }
            $status = $e instanceof HttpExceptionInterface ? $e->getStatusCode() : 500;
            $mensajes = [404 => 'Ruta no encontrada', 405 => 'Método HTTP no permitido para esta ruta'];

            return RespuestaApi::error($mensajes[$status] ?? ($status === 500 ? 'Error interno del servidor' : $e->getMessage()), $status);
        });
    })->create();
