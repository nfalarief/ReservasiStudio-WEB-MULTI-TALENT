<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class ActiveAccount
{
    public function handle(Request $request, Closure $next, string ...$roles)
    {
        $u = $request->user();
        abort_unless($u->active && (! $roles || in_array($u->role, $roles, true)), 403);
        if ($u->operator()) {
            abort_unless($u->tenant_id && $u->tenant, 403);
        }

        return $next($request);
    }
}
