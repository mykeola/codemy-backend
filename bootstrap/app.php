<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withSchedule(function (\Illuminate\Console\Scheduling\Schedule $schedule) {
        $schedule->command('subscriptions:check-expiry')->dailyAt('09:00');
    })
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'is_lecturer' => \App\Http\Middleware\IsLecturer::class,
            'is_admin' => \App\Http\Middleware\IsAdmin::class,
        ]);
        
        // Add this to allow ?token=... for streaming
        $middleware->append(\App\Http\Middleware\AddAuthTokenFromQuery::class);

        $middleware->redirectGuestsTo(fn (Request $request) => $request->is('api/*') ? null : route('login'));
    })
    // --- ADD THIS SECTION ---
    ->withEvents(discover: [
        __DIR__.'/../app/Modules/Subscription/Listeners',
        __DIR__.'/../app/Modules/Payment/Listeners',
    ])
    // ------------------------
    ->withExceptions(function (Exceptions $exceptions): void {
        // 1. Force JSON for all API errors
        $exceptions->shouldRenderJsonWhen(function (Request $request, Throwable $e) {
            if ($request->is('api/*')) {
                return true;
            }
            return $request->expectsJson();
        });

        // 2. Custom Rendering for API
        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                
                // Handle 404 Not Found
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\NotFoundHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => 'The requested resource or endpoint was not found.',
                        'error_code' => 404
                    ], 404);
                }

                // Handle 403 Forbidden (Quota/Access)
                if ($e instanceof \Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException) {
                    return response()->json([
                        'success' => false,
                        'message' => $e->getMessage() ?: 'Unauthorized access.',
                        'error_code' => 403
                    ], 403);
                }

                // Generic 500 for everything else (Security Layer)
                // In Production, this hides the stack trace
                if (!config('app.debug')) {
                    return response()->json([
                        'success' => false,
                        'message' => 'A server error occurred. Please try again later.',
                        'error_code' => 500
                    ], 500);
                }
            }
        });
    })->create();