<?php

namespace App\Http\Middleware;

use App\Models\Tenant;
use App\Support\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class ResolveTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->header('X-Tenant-Host') ?: $request->getHost();
        $tenant = Tenant::forHost($host);

        abort_unless($tenant !== null, 404, 'Club no encontrado.');
        abort_if($tenant->isSuspended(), 403, 'Este club se encuentra suspendido temporalmente.');

        CurrentTenant::set($tenant->id);
        $request->attributes->set('tenant', $tenant);

        try {
            return $next($request);
        } finally {
            CurrentTenant::clear();
        }
    }
}
