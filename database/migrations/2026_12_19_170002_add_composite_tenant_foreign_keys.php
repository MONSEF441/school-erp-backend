<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        // Unique (tenant_id, id) pairs required for composite FKs
        $parents = [
            'academic_years',
            'terms',
            'levels',
            'filieres',
            'classes',
            'students',
            'guardians',
            'subjects',
            'rooms',
            'time_slots',
            'timetable_slots',
        ];

        foreach ($parents as $table) {
            DB::statement("ALTER TABLE public.{$table} ADD CONSTRAINT {$table}_tenant_id_id_uniq UNIQUE (tenant_id, id)");
        }

        // Replace single-column FKs on tenant-scoped children with composite FKs
        $replacements = [
            ['terms', 'terms_academic_year_id_foreign', 'terms_tenant_year_fk', 'academic_year_id', 'academic_years'],
            ['classes', 'classes_academic_year_id_foreign', 'classes_tenant_year_fk', 'academic_year_id', 'academic_years'],
            ['classes', 'classes_level_id_foreign', 'classes_tenant_level_fk', 'level_id', 'levels'],
            ['filieres', 'filieres_level_id_foreign', 'filieres_tenant_level_fk', 'level_id', 'levels'],
            ['enrollments', 'enrollments_student_id_foreign', 'enrollments_tenant_student_fk', 'student_id', 'students'],
            ['enrollments', 'enrollments_class_id_foreign', 'enrollments_tenant_class_fk', 'class_id', 'classes'],
            ['enrollments', 'enrollments_academic_year_id_foreign', 'enrollments_tenant_year_fk', 'academic_year_id', 'academic_years'],
            ['student_guardians', 'student_guardians_student_id_foreign', 'student_guardians_tenant_student_fk', 'student_id', 'students'],
            ['student_guardians', 'student_guardians_guardian_id_foreign', 'student_guardians_tenant_guardian_fk', 'guardian_id', 'guardians'],
            ['attendance_records', 'attendance_records_student_id_foreign', 'attendance_tenant_student_fk', 'student_id', 'students'],
            ['grades', 'grades_student_id_foreign', 'grades_tenant_student_fk', 'student_id', 'students'],
            ['grades', 'grades_subject_id_foreign', 'grades_tenant_subject_fk', 'subject_id', 'subjects'],
            ['grades', 'grades_term_id_foreign', 'grades_tenant_term_fk', 'term_id', 'terms'],
            ['timetable_slots', 'timetable_slots_class_id_foreign', 'timetable_tenant_class_fk', 'class_id', 'classes'],
            ['timetable_slots', 'timetable_slots_subject_id_foreign', 'timetable_tenant_subject_fk', 'subject_id', 'subjects'],
            ['timetable_slots', 'timetable_slots_time_slot_id_foreign', 'timetable_tenant_slot_fk', 'time_slot_id', 'time_slots'],
        ];

        foreach ($replacements as [$child, $oldFk, $newFk, $col, $parent]) {
            DB::statement("ALTER TABLE public.{$child} DROP CONSTRAINT IF EXISTS {$oldFk}");
            DB::statement("ALTER TABLE public.{$child} ADD CONSTRAINT {$newFk} FOREIGN KEY (tenant_id, {$col}) REFERENCES public.{$parent} (tenant_id, id) ON DELETE CASCADE");
        }

        // Nullable composite FKs
        DB::statement('ALTER TABLE public.classes DROP CONSTRAINT IF EXISTS classes_filiere_id_foreign');
        DB::statement('ALTER TABLE public.classes ADD CONSTRAINT classes_tenant_filiere_fk FOREIGN KEY (tenant_id, filiere_id) REFERENCES public.filieres (tenant_id, id) ON DELETE SET NULL');

        DB::statement('ALTER TABLE public.attendance_records DROP CONSTRAINT IF EXISTS attendance_records_timetable_slot_id_foreign');
        DB::statement('ALTER TABLE public.attendance_records ADD CONSTRAINT attendance_tenant_slot_fk FOREIGN KEY (tenant_id, timetable_slot_id) REFERENCES public.timetable_slots (tenant_id, id) ON DELETE SET NULL');

        DB::statement('ALTER TABLE public.timetable_slots DROP CONSTRAINT IF EXISTS timetable_slots_room_id_foreign');
        DB::statement('ALTER TABLE public.timetable_slots ADD CONSTRAINT timetable_tenant_room_fk FOREIGN KEY (tenant_id, room_id) REFERENCES public.rooms (tenant_id, id) ON DELETE SET NULL');
    }

    public function down(): void
    {
        DB::statement('ALTER TABLE public.timetable_slots DROP CONSTRAINT IF EXISTS timetable_tenant_room_fk');
        DB::statement('ALTER TABLE public.attendance_records DROP CONSTRAINT IF EXISTS attendance_tenant_slot_fk');
        DB::statement('ALTER TABLE public.classes DROP CONSTRAINT IF EXISTS classes_tenant_filiere_fk');

        foreach ([
            ['timetable_slots', 'timetable_tenant_slot_fk'],
            ['timetable_slots', 'timetable_tenant_subject_fk'],
            ['timetable_slots', 'timetable_tenant_class_fk'],
            ['grades', 'grades_tenant_term_fk'],
            ['grades', 'grades_tenant_subject_fk'],
            ['grades', 'grades_tenant_student_fk'],
            ['attendance_records', 'attendance_tenant_student_fk'],
            ['student_guardians', 'student_guardians_tenant_guardian_fk'],
            ['student_guardians', 'student_guardians_tenant_student_fk'],
            ['enrollments', 'enrollments_tenant_year_fk'],
            ['enrollments', 'enrollments_tenant_class_fk'],
            ['enrollments', 'enrollments_tenant_student_fk'],
            ['filieres', 'filieres_tenant_level_fk'],
            ['classes', 'classes_tenant_level_fk'],
            ['classes', 'classes_tenant_year_fk'],
            ['terms', 'terms_tenant_year_fk'],
        ] as [$child, $fk]) {
            DB::statement("ALTER TABLE public.{$child} DROP CONSTRAINT IF EXISTS {$fk}");
        }

        foreach ([
            'timetable_slots', 'time_slots', 'rooms', 'subjects', 'guardians',
            'students', 'classes', 'filieres', 'levels', 'terms', 'academic_years',
        ] as $table) {
            DB::statement("ALTER TABLE public.{$table} DROP CONSTRAINT IF EXISTS {$table}_tenant_id_id_uniq");
        }
    }
};