<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // 1. tenant_id indexes on tenant-scoped tables (critical for RLS + query builder)
        $tenantTables = [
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
            'users',
        ];

        foreach ($tenantTables as $table) {
            DB::statement("CREATE INDEX IF NOT EXISTS {$table}_tenant_id_idx ON public.{$table} (tenant_id)");
        }

        // 2. Tenant-scoped uniqueness (prevents duplicate codes, terms, classes, matricules)
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS terms_tenant_year_name_uniq ON public.terms (tenant_id, academic_year_id, name)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS classes_tenant_year_name_uniq ON public.classes (tenant_id, academic_year_id, name)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS levels_tenant_code_uniq ON public.levels (tenant_id, code)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS filieres_tenant_code_uniq ON public.filieres (tenant_id, code)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS subjects_tenant_code_uniq ON public.subjects (tenant_id, code)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS rooms_tenant_code_uniq ON public.rooms (tenant_id, code)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS students_tenant_matricule_uniq ON public.students (tenant_id, matricule) WHERE matricule IS NOT NULL');

        // 3. Prevent duplicate grades & attendance entries
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS grades_student_subject_term_uniq ON public.grades (tenant_id, student_id, subject_id, term_id)');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS attendance_slot_uniq ON public.attendance_records (tenant_id, student_id, timetable_slot_id, attendance_date) WHERE timetable_slot_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS attendance_day_uniq ON public.attendance_records (tenant_id, student_id, attendance_date) WHERE timetable_slot_id IS NULL');

        // 4. Tenant-scoped user role assignments (handles NULL scope_id cleanly)
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS user_role_scopes_tenant_uniq ON public.user_role_scopes (tenant_id, user_id, role_id, scope_type) WHERE scope_id IS NULL');
        DB::statement('CREATE UNIQUE INDEX IF NOT EXISTS user_role_scopes_scoped_uniq ON public.user_role_scopes (tenant_id, user_id, role_id, scope_type, scope_id) WHERE scope_id IS NOT NULL');

        // 5. CHECK constraints for dates, scores, times, capacities, and import counts
        DB::statement('ALTER TABLE public.academic_years ADD CONSTRAINT academic_years_dates_chk CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE public.terms ADD CONSTRAINT terms_dates_chk CHECK (end_date >= start_date)');
        DB::statement('ALTER TABLE public.grades ADD CONSTRAINT grades_score_chk CHECK (score >= 0 AND max_score > 0 AND score <= max_score)');
        DB::statement('ALTER TABLE public.time_slots ADD CONSTRAINT time_slots_range_chk CHECK (end_time > start_time AND day_of_week BETWEEN 0 AND 6)');
        DB::statement('ALTER TABLE public.teacher_unavailabilities ADD CONSTRAINT teacher_unavail_range_chk CHECK (end_time > start_time AND day_of_week BETWEEN 0 AND 6)');
        DB::statement('ALTER TABLE public.import_batches ADD CONSTRAINT import_batches_counts_chk CHECK (total_rows >= 0 AND processed_rows >= 0)');
        DB::statement('ALTER TABLE public.classes ADD CONSTRAINT classes_capacity_chk CHECK (capacity IS NULL OR capacity > 0)');
        DB::statement('ALTER TABLE public.rooms ADD CONSTRAINT rooms_capacity_chk CHECK (capacity IS NULL OR capacity > 0)');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE public.rooms DROP CONSTRAINT IF EXISTS rooms_capacity_chk');
        DB::statement('ALTER TABLE public.classes DROP CONSTRAINT IF EXISTS classes_capacity_chk');
        DB::statement('ALTER TABLE public.import_batches DROP CONSTRAINT IF EXISTS import_batches_counts_chk');
        DB::statement('ALTER TABLE public.teacher_unavailabilities DROP CONSTRAINT IF EXISTS teacher_unavail_range_chk');
        DB::statement('ALTER TABLE public.time_slots DROP CONSTRAINT IF EXISTS time_slots_range_chk');
        DB::statement('ALTER TABLE public.grades DROP CONSTRAINT IF EXISTS grades_score_chk');
        DB::statement('ALTER TABLE public.terms DROP CONSTRAINT IF EXISTS terms_dates_chk');
        DB::statement('ALTER TABLE public.academic_years DROP CONSTRAINT IF EXISTS academic_years_dates_chk');

        foreach ([
            'user_role_scopes_scoped_uniq',
            'user_role_scopes_tenant_uniq',
            'attendance_day_uniq',
            'attendance_slot_uniq',
            'grades_student_subject_term_uniq',
            'students_tenant_matricule_uniq',
            'rooms_tenant_code_uniq',
            'subjects_tenant_code_uniq',
            'filieres_tenant_code_uniq',
            'levels_tenant_code_uniq',
            'classes_tenant_year_name_uniq',
            'terms_tenant_year_name_uniq',
        ] as $idx) {
            DB::statement("DROP INDEX IF EXISTS public.{$idx}");
        }

        foreach ([
            'academic_years', 'attendance_records', 'audit_logs', 'classes', 'enrollments',
            'filieres', 'grades', 'guardians', 'import_batches', 'levels', 'rooms',
            'student_guardians', 'students', 'subjects', 'subscriptions',
            'teacher_unavailabilities', 'terms', 'time_slots', 'timetable_slots',
            'user_role_scopes', 'users',
        ] as $table) {
            DB::statement("DROP INDEX IF EXISTS public.{$table}_tenant_id_idx");
        }
    }
};