<?php

use App\Exceptions\StorageConflictException;
use App\Http\Middleware\AuthenticateSession;
use App\Http\Middleware\RequireRole;
use App\Support\SafeExceptionReporter;
use Illuminate\Contracts\Cache\LockTimeoutException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        then: function (): void {
            Route::get('api/health', fn () => response()->json([
                'message' => 'Backend PiketYuk berjalan.',
                'data' => ['status' => 'ok'],
            ])->header('Cache-Control', 'no-store'));

            Route::middleware('web')
                ->prefix('api')
                ->group(__DIR__.'/../routes/api.php');
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        if (env('PIKET_CONTAINER_RUNTIME', false)) {
            // Vercel mengakhiri TLS sebelum request masuk ke container.
            $middleware->trustProxies(
                at: '*',
                headers: Request::HEADER_X_FORWARDED_FOR | Request::HEADER_X_FORWARDED_PROTO,
            );
        }

        $middleware->alias([
            'piket.session' => AuthenticateSession::class,
            'piket.role' => RequireRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->dontReport([StorageConflictException::class, LockTimeoutException::class]);

        $exceptions->report(function (Throwable $exception): ?bool {
            if (! env('PIKET_CONTAINER_RUNTIME', false)) {
                return null;
            }

            SafeExceptionReporter::write($exception);

            return false;
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api', 'api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (LockTimeoutException $exception, Request $request) {
            if ($request->is('api', 'api/*')) {
                return response()->json(['message' => 'Permintaan sebelumnya masih diproses. Silakan coba lagi.'], 503)
                    ->header('Retry-After', '1');
            }
        });

        $exceptions->render(function (StorageConflictException $exception, Request $request) {
            if ($request->is('api', 'api/*')) {
                return response()->json(['message' => $exception->getMessage()], 409);
            }
        });

        $exceptions->respond(function (Response $response, Throwable $exception, Request $request): Response {
            if (! $request->is('api', 'api/*')) {
                return $response;
            }

            if ($exception instanceof LockTimeoutException) {
                $response->headers->set('Cache-Control', 'no-store');
                return $response;
            }

            $status = $response->getStatusCode();
            $message = match (true) {
                $status >= 500 => 'Terjadi kesalahan pada server.',
                $status === 419 => 'Token CSRF tidak valid atau telah kedaluwarsa.',
                $status === 404 => 'Data atau endpoint tidak ditemukan.',
                $status === 405 => 'Metode HTTP tidak didukung.',
                $exception instanceof HttpExceptionInterface => $exception->getMessage(),
                default => null,
            };

            if ($message !== null) {
                $headers = $exception instanceof HttpExceptionInterface ? $exception->getHeaders() : [];
                $response = response()->json(['message' => $message], $status, $headers);
            }

            $response->headers->set('Cache-Control', 'no-store');

            return $response;
        });
    })->create();
