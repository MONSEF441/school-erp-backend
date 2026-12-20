<?php

namespace Tests\Concerns;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

trait InteractsWithTenants
{
    protected function createTenant(string $subdomain): string
    {
        $id = (string) Str::uuid();

        DB::table('tenants')->insert([
            'id' => $id,
            'name' => "School {$subdomain}",
            'subdomain' => $subdomain,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $id;
    }

    protected function assignRole(string $tenantId, int $userId, string $code): void
    {
        $roleId = DB::table('roles')->where('code', $code)->value('id');

        if (! $roleId) {
            $roleId = (string) Str::uuid();
            DB::table('roles')->insert([
                'id' => $roleId,
                'code' => $code,
                'name' => ucfirst($code),
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        DB::table('user_role_scopes')->insert([
            'id' => (string) Str::uuid(),
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'role_id' => $roleId,
            'scope_type' => 'tenant',
            'scope_id' => null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
}