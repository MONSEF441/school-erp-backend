<?php

use Illuminate\Database\QueryException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__ . '/../routes/web.php',
        api: __DIR__ . '/../routes/api.php',
        commands: __DIR__ . '/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'tenant.context' => \App\Http\Middleware\SetTenantContext::class,
            'tenant.role' => \App\Http\Middleware\RequireTenantRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn(Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (QueryException $e, Request $request) {
            if (!$request->is('api/*') && !$request->expectsJson()) {
                return null;
            }

            $sqlState = (string) ($e->errorInfo[0] ?? $e->getCode());

            return match ($sqlState) {
                '23505' => response()->json(['message' => 'Duplicate record for this tenant.'], 409),
                '23503' => response()->json(['message' => 'Referenced record does not exist or belongs to another tenant.'], 422),
                '23514' => response()->json(['message' => 'Value violates a database check constraint.'], 422),
                default => null,
            };
        });
    })->create();