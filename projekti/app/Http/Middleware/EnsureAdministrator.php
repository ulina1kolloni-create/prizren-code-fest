<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureAdministrator
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user
            && in_array($user->role, ['super_admin', 'admin', 'moderator'], true)
            && $user->is_active,
            403,
        );

        return $next($request);
    }
}
