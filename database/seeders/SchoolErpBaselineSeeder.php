<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

class SchoolErpBaselineSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        // 1. Default plans (global)
        $plans = [
            ['code' => 'starter', 'name' => 'Starter', 'max_students' => 300, 'max_users' => 30],
            ['code' => 'pro', 'name' => 'Pro', 'max_students' => 1500, 'max_users' => 150],
        ];

        foreach ($plans as $plan) {
            $planId = DB::table('plans')->where('code', $plan['code'])->value('id') ?? (string) Str::uuid();

            DB::table('plans')->updateOrInsert(
                ['code' => $plan['code']],
                [
                    'id' => $planId,
                    'name' => $plan['name'],
                    'max_students' => $plan['max_students'],
                    'max_users' => $plan['max_users'],
                    'features_json' => json_encode(['rls' => true, 'imports' => true]),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // 2. Default roles (global)
        $roleCodes = ['school_admin', 'director', 'teacher', 'registrar', 'guardian', 'student'];
        foreach ($roleCodes as $code) {
            $roleId = DB::table('roles')->where('code', $code)->value('id') ?? (string) Str::uuid();

            DB::table('roles')->updateOrInsert(
                ['code' => $code],
                [
                    'id' => $roleId,
                    'name' => Str::headline($code),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // 3. Default permissions (global)
        $permCodes = [
            'tenants.manage',
            'users.manage',
            'academics.manage',
            'students.manage',
            'enrollments.manage',
            'timetable.manage',
            'attendance.manage',
            'grades.manage',
            'imports.manage',
            'audit.view',
        ];

        foreach ($permCodes as $code) {
            $permId = DB::table('permissions')->where('code', $code)->value('id') ?? (string) Str::uuid();

            DB::table('permissions')->updateOrInsert(
                ['code' => $code],
                [
                    'id' => $permId,
                    'description' => Str::headline(str_replace('.', ' ', $code)),
                    'created_at' => $now,
                    'updated_at' => $now,
                ]
            );
        }

        // 4. Grant all permissions to school_admin
        $adminRoleId = DB::table('roles')->where('code', 'school_admin')->value('id');
        $permissionIds = DB::table('permissions')->pluck('id');
        foreach ($permissionIds as $permId) {
            DB::table('role_permissions')->updateOrInsert(
                [
                    'role_id' => $adminRoleId,
                    'permission_id' => $permId,
                ],
                []
            );
        }

        // 5. Demo tenant + subscription + admin user
        $tenantId = DB::table('tenants')->where('subdomain', 'demo')->value('id') ?? (string) Str::uuid();
        DB::table('tenants')->updateOrInsert(
            ['subdomain' => 'demo'],
            [
                'id' => $tenantId,
                'name' => 'Demo School',
                'locale' => 'fr',
                'status' => 'active',
                'retention_days' => 365,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $proPlanId = DB::table('plans')->where('code', 'pro')->value('id');
        if ($proPlanId && ! DB::table('subscriptions')->where('tenant_id', $tenantId)->exists()) {
            DB::table('subscriptions')->insert([
                'id' => (string) Str::uuid(),
                'tenant_id' => $tenantId,
                'plan_id' => $proPlanId,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        }

        DB::table('users')->updateOrInsert(
            ['email' => 'admin@demo.school-erp.local'],
            [
                'tenant_id' => $tenantId,
                'name' => 'Demo Admin',
                'password' => Hash::make('Admin123!'),
                'status' => 'active',
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        $adminUserId = DB::table('users')
            ->where('email', 'admin@demo.school-erp.local')
            ->value('id');

        if ($adminUserId && $adminRoleId) {
            $existingScope = DB::table('user_role_scopes')
                ->where('tenant_id', $tenantId)
                ->where('user_id', $adminUserId)
                ->where('role_id', $adminRoleId)
                ->where('scope_type', 'tenant')
                ->whereNull('scope_id')
                ->exists();

            if (! $existingScope) {
                DB::table('user_role_scopes')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenantId,
                    'user_id' => $adminUserId,
                    'role_id' => $adminRoleId,
                    'scope_type' => 'tenant',
                    'scope_id' => null,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }
    }
}