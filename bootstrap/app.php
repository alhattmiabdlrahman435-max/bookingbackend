<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

$vercelFlag = $_SERVER['VERCEL'] ?? $_ENV['VERCEL'] ?? getenv('VERCEL');
$isReadOnlyRuntime = ($vercelFlag !== false && $vercelFlag !== '')
    || ! is_writable(__DIR__.'/cache')
    || ! is_writable(__DIR__.'/../storage');

if ($isReadOnlyRuntime) {
    $tmpStorage = '/tmp/storage';
    $tmpBootstrapCache = '/tmp/bootstrap/cache';

    foreach ([
        $tmpBootstrapCache,
        $tmpStorage,
        $tmpStorage.'/app/public',
        $tmpStorage.'/framework/cache/data',
        $tmpStorage.'/framework/sessions',
        $tmpStorage.'/framework/views',
        $tmpStorage.'/logs',
    ] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
    }

    $cacheEnvOverrides = [
        'APP_SERVICES_CACHE' => $tmpBootstrapCache.'/services.php',
        'APP_CONFIG_CACHE' => $tmpBootstrapCache.'/config.php',
        'APP_ROUTES_CACHE' => $tmpBootstrapCache.'/routes-v7.php',
        'APP_EVENTS_CACHE' => $tmpBootstrapCache.'/events.php',
        'VIEW_COMPILED_PATH' => $tmpStorage.'/framework/views',
    ];

    if (! file_exists(__DIR__.'/cache/packages.php')) {
        $cacheEnvOverrides['APP_PACKAGES_CACHE'] = $tmpBootstrapCache.'/packages.php';
    }

    foreach ($cacheEnvOverrides as $key => $value) {
        if (($_SERVER[$key] ?? $_ENV[$key] ?? getenv($key)) === false || ($_SERVER[$key] ?? $_ENV[$key] ?? '') === '') {
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
            putenv("{$key}={$value}");
        }
    }
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->api(prepend: [
            \App\Http\Middleware\ForceJsonResponse::class,
        ]);

        $middleware->alias([
            'admin' => \App\Http\Middleware\AdminMiddleware::class,
            'owner' => \App\Http\Middleware\OwnerMiddleware::class,
            'force.json' => \App\Http\Middleware\ForceJsonResponse::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e): void {
            error_log(sprintf(
                '[NAZEEL_ERR] %s: %s @ %s:%d',
                $e::class,
                mb_substr($e->getMessage(), 0, 400),
                basename($e->getFile()),
                $e->getLine()
            ));
        });

        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

if ($isReadOnlyRuntime) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
