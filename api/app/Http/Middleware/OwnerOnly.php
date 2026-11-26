<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class OwnerOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user && $user->is_active && $user->isOwner(),
            403,
            'Esta acción está permitida solo para el dueño del club.'
        );

        return $next($request);
    }
}
