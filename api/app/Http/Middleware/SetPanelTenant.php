<?php

namespace App\Http\Middleware;

use App\Support\CurrentTenant;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SetPanelTenant
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Tu usuario se encuentra desactivado.');
        abort_unless($user->tenant_id !== null, 403, 'Este usuario no pertenece a ningún club.');

        $tenant = $user->tenant;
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
