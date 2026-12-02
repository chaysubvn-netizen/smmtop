<?php

use App\Http\Middleware\CheckAdminRole;
use App\Http\Middleware\CheckBlockedIp;
use App\Http\Middleware\CheckDomain;
use App\Http\Middleware\CheckMaintenance;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\RejectBrowserAccessToApi;
use App\Http\Middleware\SecurityHeadersMiddleware;
use App\Http\Middleware\SetLocale;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php', health: '/up',
        then: function (): void { require base_path('routes/inertia.php'); },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'admin' => CheckAdminRole::class, 'domain' => CheckDomain::class,
            'blocked.ip' => CheckBlockedIp::class, 'reject.browser.api' => RejectBrowserAccessToApi::class,
            'admin.api.auth' => \App\Http\Middleware\AdminApiAuth::class,
        ]);
        $middleware->throttleApi();
        $middleware->api(append: [RejectBrowserAccessToApi::class]);
        $middleware->web(prepend: [CheckBlockedIp::class]);
        $middleware->web(append: [HandleInertiaRequests::class, CheckMaintenance::class, SetLocale::class, SecurityHeadersMiddleware::class]);
        $middleware->validateCsrfTokens(except: ['webhook/*', 'resend/*', 'adminapi/*']);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->report(function (\Throwable $e): void {
            try {
                $request = request();
                \App\Models\ErrorLog::create([
                    'user_id' => \Illuminate\Support\Facades\Auth::id(),
                    'site_id' => \App\Models\Site::getCurrentSite()?->id,
                    'request_id' => $request->header('X-Request-ID'),
                    'exception_class' => get_class($e),
                    'message' => mb_substr($e->getMessage(), 0, 65535),
                    'file' => $e->getFile(),
                    'line' => $e->getLine(),
                    'url' => mb_substr($request->fullUrl(), 0, 65535),
                    'method' => $request->method(),
                    'ip_address' => $request->ip(),
                    'user_agent' => mb_substr((string) $request->userAgent(), 0, 65535),
                    'status_code' => method_exists($e, 'getStatusCode') ? $e->getStatusCode() : 500,
                    'context' => [
                        'route' => $request->route()?->getName(),
                        'route_uri' => $request->route()?->uri(),
                    ],
                ]);
            } catch (\Throwable $loggingFailure) {
                \Illuminate\Support\Facades\Log::error('Failed to persist error log', [
                    'error' => $loggingFailure->getMessage(),
                ]);
            }
        });

        $exceptions->render(function (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $e, $request) {
            if (!$request->expectsJson() && !$request->is('api/*')) return \Inertia\Inertia::render('Errors/NotFound');
        });
        $exceptions->render(function (\Throwable $e, $request) {
            if (!$request->expectsJson() && !$request->is('api/*') && config('app.debug') === false) return \Inertia\Inertia::render('Errors/ServerError');
        });
        $exceptions->render(function (TokenMismatchException $e, $request) {
            if ($request->expectsJson()) return response()->json(['message' => 'Phiên làm việc đã hết hạn, vui lòng tải lại trang.'], 419);
            abort(419);
        });
        $exceptions->render(function (MethodNotAllowedHttpException $e, $request) {
            if ($request->expectsJson()) return response()->json(['message' => 'Not Found'], 404);
            abort(404);
        });
    })->create();
