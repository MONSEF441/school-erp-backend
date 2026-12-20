<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'academic_years',
            'attendance_records',
            'audit_logs',
            'classes',
            'enrollments',
            'filieres',
            'grades',
            'guardians',
            'import_batches',
            'levels',
            'rooms',
            'student_guardians',
            'students',
            'subjects',
            'subscriptions',
            'teacher_unavailabilities',
            'terms',
            'time_slots',
            'timetable_slots',
            'user_role_scopes',
        ];

        foreach ($tables as $table) {
            DB::statement(<<<SQL
                ALTER POLICY tenant_isolation_policy ON public.{$table}
                  USING (
                    NULLIF(current_setting('app.current_tenant_id', true), '') IS NOT NULL
                    AND tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                  )
                  WITH CHECK (
                    NULLIF(current_setting('app.current_tenant_id', true), '') IS NOT NULL
                    AND tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                  )
            SQL);
        }
    }

    public function down(): void
    {
        $tables = [
            'academic_years',
            'attendance_records',
            'audit_logs',
            'classes',
            'enrollments',
            'filieres',
            'grades',
            'guardians',
            'import_batches',
            'levels',
            'rooms',
            'student_guardians',
            'students',
            'subjects',
            'subscriptions',
            'teacher_unavailabilities',
            'terms',
            'time_slots',
            'timetable_slots',
            'user_role_scopes',
        ];

        foreach ($tables as $table) {
            DB::statement(<<<SQL
                ALTER POLICY tenant_isolation_policy ON public.{$table}
                  USING (
                    (NULLIF(current_setting('app.current_tenant_id', true), ''::text) IS NULL)
                    OR (tenant_id = (NULLIF(current_setting('app.current_tenant_id', true), ''::text))::uuid)
                  )
                  WITH CHECK (
                    tenant_id = (NULLIF(current_setting('app.current_tenant_id', true), ''::text))::uuid
                  )
            SQL);
        }
    }
};