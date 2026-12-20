<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $tables = [
            'enrollments',
            'timetable_slots',
            'grades',
            'attendance_records',
            'import_batches',
        ];

        foreach ($tables as $table) {
            DB::statement("ALTER TABLE {$table} ENABLE ROW LEVEL SECURITY;");
            DB::statement("ALTER TABLE {$table} FORCE ROW LEVEL SECURITY;");
            DB::statement("DROP POLICY IF EXISTS tenant_isolation_policy ON {$table};");
            DB::statement("
                CREATE POLICY tenant_isolation_policy ON {$table}
                USING (
                    NULLIF(current_setting('app.current_tenant_id', true), '') IS NULL
                    OR tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                )
                WITH CHECK (
                    tenant_id = NULLIF(current_setting('app.current_tenant_id', true), '')::uuid
                );
            ");
        }
    }

    public function down(): void
    {
        $tables = [
            'enrollments',
            'timetable_slots',
            'grades',
            'attendance_records',
            'import_batches',
        ];

        foreach ($tables as $table) {
            DB::statement("DROP POLICY IF EXISTS tenant_isolation_policy ON {$table};");
            DB::statement("ALTER TABLE {$table} NO FORCE ROW LEVEL SECURITY;");
            DB::statement("ALTER TABLE {$table} DISABLE ROW LEVEL SECURITY;");
        }
    }
};