<?php

use App\Http\Middleware\OwnerOnly;
use App\Http\Middleware\ResolveTenant;
use App\Http\Middleware\SetPanelTenant;
use App\Http\Middleware\SuperAdminOnly;
use Illuminate\Contracts\Auth\Middleware\AuthenticatesRequests;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Laravel\Sanctum\Http\Middleware\EnsureFrontendRequestsAreStateful;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->statefulApi();

        $middleware->alias([
            'tenant.public' => ResolveTenant::class,
            'tenant.panel' => SetPanelTenant::class,
            'super.admin' => SuperAdminOnly::class,
            'panel.owner' => OwnerOnly::class,
        ]);

        // Regla obligatoria (CLAUDE.md): ResolveTenant antes de EnsureFrontendRequestsAreStateful,
        // AuthenticatesRequests y SubstituteBindings.
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: SetPanelTenant::class);
        $middleware->prependToPriorityList(before: SubstituteBindings::class, prepend: ResolveTenant::class);
        $middleware->prependToPriorityList(before: AuthenticatesRequests::class, prepend: ResolveTenant::class);
        $middleware->prependToPriorityList(before: EnsureFrontendRequestsAreStateful::class, prepend: ResolveTenant::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();
