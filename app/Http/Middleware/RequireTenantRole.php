<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class RequireTenantRole
{
    private const ROLE_ALIASES = [
        'admin' => ['admin', 'school_admin'],
        'school_admin' => ['school_admin', 'admin'],
    ];

    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $tenantId = (string) $request->attributes->get('tenant_id');
        $user = $request->user();

        if (! $user || $tenantId === '') {
            return response()->json(['message' => 'Unauthorized.'], 401);
        }

        $expandedRoles = [];
        foreach ($roles as $role) {
            foreach (self::ROLE_ALIASES[$role] ?? [$role] as $alias) {
                $expandedRoles[$alias] = true;
            }
        }

        $allowed = DB::table('user_role_scopes')
            ->join('roles', 'roles.id', '=', 'user_role_scopes.role_id')
            ->where('user_role_scopes.tenant_id', $tenantId)
            ->where('user_role_scopes.user_id', $user->id)
            ->whereIn('roles.code', array_keys($expandedRoles))
            ->exists();

        if (! $allowed) {
            return response()->json(['message' => 'Forbidden for this tenant role.'], 403);
        }

        return $next($request);
    }
}