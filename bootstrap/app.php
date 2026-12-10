<?php

use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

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
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Format d'erreur unique (application/problem+json) pour /api/*
        $exceptions->render(function (Throwable $e, Request $request) {
            // Les pages web et les réponses déjà construites ne changent pas
            if (! $request->is('api/*') || $e instanceof HttpResponseException) {
                return null;
            }

            $status = match (true) {
                $e instanceof ValidationException => $e->status,
                $e instanceof AuthenticationException => 401,
                $e instanceof HttpExceptionInterface => $e->getStatusCode(),
                default => 500,
            };

            $problem = [
                'type' => 'about:blank',
                'title' => Response::$statusTexts[$status] ?? 'Error',
                'status' => $status,
                // Messages fixes : aucun détail interne ne sort de l'API
                'detail' => match ($status) {
                    401 => 'Authentification requise.',
                    403 => 'Accès refusé.',
                    404 => 'Ressource introuvable.',
                    405 => 'Méthode non autorisée.',
                    422 => 'Les données envoyées sont invalides.',
                    500 => 'Une erreur interne est survenue.',
                    default => 'La requête a échoué.',
                },
            ];

            if ($e instanceof ValidationException) {
                $problem['errors'] = $e->errors();
            }

            // Conserve les en-têtes utiles (ex. : Allow pour une 405)
            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json($problem, $status, [
                ...$headers,
                'Content-Type' => 'application/problem+json',
            ]);
        });
    })->create();
