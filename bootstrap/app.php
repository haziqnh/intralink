<?php

declare(strict_types=1);

use App\Http\Middleware\ApplySecurityHeaders;
use App\Http\Middleware\BlockDemoSwitcherInProduction;
use App\Http\Middleware\EnforceExternalZeroTrustSession;
use App\Http\Middleware\EnsureExternalCompanyScope;
use App\Http\Middleware\EnsureUserActive;
use App\Http\Middleware\RequireStepUpOtp;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function (): void {
            Route::middleware('web')
                ->group(base_path('routes/student.php'));

            Route::middleware('web')
                ->group(base_path('routes/external.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            ApplySecurityHeaders::class,
        ]);

        $middleware->alias([
            'active' => EnsureUserActive::class,
            'demo.switcher' => BlockDemoSwitcherInProduction::class,
            'external.zt' => EnforceExternalZeroTrustSession::class,
            'external.scope' => EnsureExternalCompanyScope::class,
            'step-up' => RequireStepUpOtp::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->redirectGuestsTo(function (\Illuminate\Http\Request $request): string {
            if ($request->is('admin*') || $request->is('usv*') || $request->is('staff*')) {
                return route('staff.login');
            }

            if ($request->is('hr*') || $request->is('supervisor*') || $request->is('external*')) {
                return route('visitor');
            }

            return route('student.login');
        });
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
