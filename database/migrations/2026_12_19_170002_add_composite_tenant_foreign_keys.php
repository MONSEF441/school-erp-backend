<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        $constraintExists = function (string $table, string $constraint): bool {
            $row = DB::selectOne(
                <<<'SQL'
                    SELECT 1 AS found
                    FROM pg_constraint
                    WHERE conname = ?
                      AND conrelid = ?::regclass
                    LIMIT 1
                SQL,
                [$constraint, "public.{$table}"]
            );

            return $row !== null;
        };

        $addUniqueConstraint = function (string $table, string $constraint, string $columns) use ($constraintExists): void {
            if (! $constraintExists($table, $constraint)) {
                DB::statement("ALTER TABLE public.{$table} ADD CONSTRAINT {$constraint} UNIQUE ({$columns})");
            }
        };

        $addForeignKey = function (
            string $table,
            string $constraint,
            string $columns,
            string $refTable,
            string $refColumns,
            string $onDelete
        ) use ($constraintExists): void {
            if (! $constraintExists($table, $constraint)) {
                DB::statement(
                    "ALTER TABLE public.{$table} ADD CONSTRAINT {$constraint} FOREIGN KEY ({$columns}) REFERENCES public.{$refTable} ({$refColumns}) ON DELETE {$onDelete}"
                );
            }
        };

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
            $addUniqueConstraint($table, "{$table}_tenant_id_id_uniq", 'tenant_id, id');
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
            $addForeignKey($child, $newFk, "tenant_id, {$col}", $parent, 'tenant_id, id', 'CASCADE');
        }

        // Nullable composite FKs
        DB::statement('ALTER TABLE public.classes DROP CONSTRAINT IF EXISTS classes_filiere_id_foreign');
        $addForeignKey('classes', 'classes_tenant_filiere_fk', 'tenant_id, filiere_id', 'filieres', 'tenant_id, id', 'SET NULL');

        DB::statement('ALTER TABLE public.attendance_records DROP CONSTRAINT IF EXISTS attendance_records_timetable_slot_id_foreign');
        $addForeignKey('attendance_records', 'attendance_tenant_slot_fk', 'tenant_id, timetable_slot_id', 'timetable_slots', 'tenant_id, id', 'SET NULL');

        DB::statement('ALTER TABLE public.timetable_slots DROP CONSTRAINT IF EXISTS timetable_slots_room_id_foreign');
        $addForeignKey('timetable_slots', 'timetable_tenant_room_fk', 'tenant_id, room_id', 'rooms', 'tenant_id, id', 'SET NULL');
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