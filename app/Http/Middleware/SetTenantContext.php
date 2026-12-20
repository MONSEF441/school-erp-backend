<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Symfony\Component\HttpFoundation\Response;

class SetTenantContext
{
    public function handle(Request $request, Closure $next): Response
    {
        $host = $request->getHost();
        $headerTenant = trim((string) $request->header('X-Tenant', ''));

        if ($headerTenant !== '') {
            $subdomain = $headerTenant;
        } elseif (app()->environment('local') && in_array($host, ['localhost', '127.0.0.1'], true)) {
            $subdomain = 'demo';
        } else {
            $subdomain = explode('.', $host)[0] ?? null;
        }

        if (! $subdomain) {
            return response()->json(['message' => 'Tenant subdomain required'], 400);
        }

        $tenant = DB::table('tenants')
            ->select(['id', 'status'])
            ->where('subdomain', $subdomain)
            ->first();

        if (! $tenant) {
            return response()->json(['message' => 'Unknown tenant'], 404);
        }

        if (in_array($tenant->status, ['suspended', 'archived'], true)) {
            return response()->json(['message' => 'Tenant is inactive'], 403);
        }

        $request->attributes->set('tenant_id', $tenant->id);

        return DB::transaction(function () use ($request, $tenant, $next) {
            DB::statement("SELECT set_config('app.current_tenant_id', ?, true)", [$tenant->id]);

            return $next($request);
        });
    }
}