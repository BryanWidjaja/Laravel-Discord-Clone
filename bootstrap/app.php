<?php

use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        commands: __DIR__ . '/../routes/console.php',
        channels: __DIR__ . '/../routes/channels.php',
        health: '/up'
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->web(append: [SetLocale::class]);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SetLocale::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (ValidationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json(
                [
                    'error' => [
                        'code' => 'VALIDATION_ERROR',
                        'message' => $exception->getMessage(),
                        'details' => $exception->errors()
                    ]
                ],
                422
            );
        });

        $exceptions->render(function (AuthenticationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json(
                [
                    'error' => [
                        'code' => 'UNAUTHENTICATED',
                        'message' => __('errors.api.unauthenticated'),
                        'details' => []
                    ]
                ],
                401
            );
        });

        $exceptions->render(function (AuthorizationException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $message = $exception->getMessage();

            if ($message === '') {
                $message = __('errors.api.forbidden');
            }

            return response()->json(
                [
                    'error' => [
                        'code' => 'FORBIDDEN',
                        'message' => $message,
                        'details' => []
                    ]
                ],
                403
            );
        });

        $exceptions->render(function (ModelNotFoundException|NotFoundHttpException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json(
                [
                    'error' => [
                        'code' => 'NOT_FOUND',
                        'message' => __('errors.api.not_found'),
                        'details' => []
                    ]
                ],
                404
            );
        });

        $exceptions->render(function (ThrottleRequestsException $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            return response()->json(
                [
                    'error' => [
                        'code' => 'TOO_MANY_REQUESTS',
                        'message' => __('errors.api.too_many_requests'),
                        'details' => []
                    ]
                ],
                429
            );
        });

        $exceptions->render(function (HttpExceptionInterface $exception, Request $request) {
            if (! $request->expectsJson()) {
                return null;
            }

            $statusCode = $exception->getStatusCode();
            $message = $exception->getMessage();

            if ($message === '') {
                $message = __('errors.api.request_failed');
            }

            return response()->json(
                [
                    'error' => [
                        'code' => 'HTTP_' . $statusCode,
                        'message' => $message,
                        'details' => []
                    ]
                ],
                $statusCode
            );
        });
    })
    ->create();
