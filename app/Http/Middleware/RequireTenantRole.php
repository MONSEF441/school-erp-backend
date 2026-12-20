<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireTenantRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $tenantId = (string) $request->attributes->get('tenant_id');
        $user = $request->user();

        if (! $user || $tenantId === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $allowed = DB::table('user_role_scopes')
            ->join('roles', 'roles.id', '=', 'user_role_scopes.role_id')
            ->where('user_role_scopes.tenant_id', $tenantId)
            ->where('user_role_scopes.user_id', $user->id)
            ->whereIn('roles.code', $roles)
            ->exists();

        if (! $allowed) {
            return response()->json(['message' => 'Forbidden for this tenant role.'], 403);
        }

        return $next($request);
    }
}