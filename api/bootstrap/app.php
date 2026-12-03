<?php

use Illuminate\Auth\Access\AuthorizationException;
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
        apiPrefix: 'api/v1',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Web login uses the Sanctum session cookie + CSRF; the app uses bearer tokens.
        $middleware->statefulApi();
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        // Every API error uses one shape: { "error": { "code": "...", "message": "..." } }.
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null;
            }

            $extra = [];

            [$status, $code, $message] = match (true) {
                $e instanceof ValidationException => [422, 'validation_failed', 'The given data was invalid.'],
                $e instanceof AuthenticationException => [401, 'unauthenticated', 'Log in to continue.'],
                $e instanceof AuthorizationException => [403, 'forbidden', 'You do not have permission for this action.'],
                $e instanceof ModelNotFoundException => [404, 'not_found', 'The requested resource was not found.'],
                $e instanceof HttpExceptionInterface => match ($e->getStatusCode()) {
                    400 => [400, 'bad_request', $e->getMessage() ?: 'Bad request.'],
                    401 => [401, 'unauthenticated', 'Log in to continue.'],
                    403 => [403, 'forbidden', 'You do not have permission for this action.'],
                    404 => [404, 'not_found', 'The requested resource was not found.'],
                    405 => [405, 'method_not_allowed', 'This method is not allowed here.'],
                    409 => [409, 'conflict', $e->getMessage() ?: 'Conflict.'],
                    419 => [419, 'csrf_mismatch', 'The page expired. Reload and try again.'],
                    429 => [429, 'too_many_requests', 'Too many attempts. Try again later.'],
                    503 => [503, 'service_unavailable', 'The site is under maintenance. Try again soon.'],
                    // Any other 5xx: never pass the exception message on.
                    default => $e->getStatusCode() >= 500
                        ? [$e->getStatusCode(), 'server_error', 'Something went wrong on the server.']
                        : [$e->getStatusCode(), 'http_error', $e->getMessage() ?: 'Request failed.'],
                },
                default => [500, 'server_error', 'Something went wrong on the server.'],
            };

            if ($e instanceof ValidationException) {
                $extra['fields'] = $e->errors();
            }

            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json(
                ['error' => ['code' => $code, 'message' => $message] + $extra],
                $status,
                $headers,
            );
        });
    })->create();
