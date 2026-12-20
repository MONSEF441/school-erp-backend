<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class DemoDataSeeder extends Seeder
{
    public function run(): void
    {
        $tenantId = DB::table('tenants')->where('subdomain', 'demo')->value('id');
        if (! $tenantId) {
            $this->command?->warn('Demo tenant not found; run SchoolErpBaselineSeeder first.');
            return;
        }

        DB::transaction(function () use ($tenantId) {
            DB::statement("SELECT set_config('app.current_tenant_id', ?, true)", [$tenantId]);

            $now = now();

            // 1. Academic Year (2026-2027)
            $yearId = DB::table('academic_years')
                ->where('tenant_id', $tenantId)
                ->where('name', '2026-2027')
                ->value('id');

            if (! $yearId) {
                $yearId = (string) Str::uuid();
                DB::table('academic_years')->insert([
                    'id' => $yearId,
                    'tenant_id' => $tenantId,
                    'name' => '2026-2027',
                    'start_date' => '2026-09-01',
                    'end_date' => '2027-06-30',
                    'is_current' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 2. Term
            $termId = DB::table('terms')
                ->where('tenant_id', $tenantId)
                ->where('academic_year_id', $yearId)
                ->where('name', 'Semestre 1')
                ->value('id');

            if (! $termId) {
                $termId = (string) Str::uuid();
                DB::table('terms')->insert([
                    'id' => $termId,
                    'tenant_id' => $tenantId,
                    'academic_year_id' => $yearId,
                    'name' => 'Semestre 1',
                    'start_date' => '2026-09-01',
                    'end_date' => '2027-01-31',
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }

            // 3. Ensure level_id (required NOT NULL) and optional filiere_id
            $levelId = null;
            if (Schema::hasTable('levels')) {
                $levelId = DB::table('levels')->where('tenant_id', $tenantId)->value('id');
                if (! $levelId) {
                    $levelId = (string) Str::uuid();
                    $levelCols = Schema::getColumnListing('levels');
                    $levelRow = [
                        'id' => $levelId,
                        'tenant_id' => $tenantId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if (in_array('name', $levelCols, true)) {
                        $levelRow['name'] = 'College';
                    }
                    if (in_array('code', $levelCols, true)) {
                        $levelRow['code'] = 'COL';
                    }
                    DB::table('levels')->insert($levelRow);
                }
            }

            $filiereId = null;
            if (Schema::hasTable('filieres')) {
                $filiereId = DB::table('filieres')->where('tenant_id', $tenantId)->value('id');
                if (! $filiereId) {
                    $filiereId = (string) Str::uuid();
                    $filiereCols = Schema::getColumnListing('filieres');
                    $filiereRow = [
                        'id' => $filiereId,
                        'tenant_id' => $tenantId,
                        'created_at' => $now,
                        'updated_at' => $now,
                    ];
                    if (in_array('level_id', $filiereCols, true) && $levelId) {
                        $filiereRow['level_id'] = $levelId;
                    }
                    if (in_array('name', $filiereCols, true)) {
                        $filiereRow['name'] = 'General';
                    }
                    if (in_array('code', $filiereCols, true)) {
                        $filiereRow['code'] = 'GEN';
                    }
                    DB::table('filieres')->insert($filiereRow);
                }
            }

            // 3b. Class (6eme A)
            $classId = DB::table('classes')
                ->where('tenant_id', $tenantId)
                ->where('name', '6eme A')
                ->value('id');

            if (! $classId) {
                $classId = (string) Str::uuid();
                $classCols = Schema::getColumnListing('classes');
                $classRow = [
                    'id' => $classId,
                    'tenant_id' => $tenantId,
                    'academic_year_id' => $yearId,
                    'name' => '6eme A',
                    'capacity' => 35,
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if (in_array('level_id', $classCols, true)) {
                    $classRow['level_id'] = $levelId;
                }
                if (in_array('filiere_id', $classCols, true)) {
                    $classRow['filiere_id'] = $filiereId;
                }
                DB::table('classes')->insert($classRow);
            }

            // 4. Subjects
            $subjects = [
                ['code' => 'MATH', 'name' => 'Mathematics', 'coefficient' => 4],
                ['code' => 'FR', 'name' => 'French', 'coefficient' => 3],
                ['code' => 'SCI', 'name' => 'Science', 'coefficient' => 2],
            ];
            $subjectIds = [];
            foreach ($subjects as $s) {
                $id = DB::table('subjects')
                    ->where('tenant_id', $tenantId)
                    ->where('code', $s['code'])
                    ->value('id');
                if (! $id) {
                    $id = (string) Str::uuid();
                    DB::table('subjects')->insert([
                        'id' => $id,
                        'tenant_id' => $tenantId,
                        'code' => $s['code'],
                        'name' => $s['name'],
                        'coefficient' => $s['coefficient'],
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                $subjectIds[$s['code']] = $id;
            }

            // 5. Students
            $students = [
                ['matricule' => 'STU-001', 'first_name' => 'Youssef', 'last_name' => 'Benali', 'birth_date' => '2014-03-12'],
                ['matricule' => 'STU-002', 'first_name' => 'Salma', 'last_name' => 'El Idrissi', 'birth_date' => '2014-07-25'],
                ['matricule' => 'STU-003', 'first_name' => 'Adam', 'last_name' => 'Tazi', 'birth_date' => '2014-11-04'],
            ];
            $studentIds = [];
            foreach ($students as $st) {
                $id = DB::table('students')
                    ->where('tenant_id', $tenantId)
                    ->where('matricule', $st['matricule'])
                    ->value('id');
                if (! $id) {
                    $id = (string) Str::uuid();
                    DB::table('students')->insert([
                        'id' => $id,
                        'tenant_id' => $tenantId,
                        'user_id' => null,
                        'matricule' => $st['matricule'],
                        'first_name' => $st['first_name'],
                        'last_name' => $st['last_name'],
                        'birth_date' => $st['birth_date'],
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
                $studentIds[] = $id;
            }

            // 6. Enrollments
            foreach ($studentIds as $studentId) {
                $exists = DB::table('enrollments')
                    ->where('tenant_id', $tenantId)
                    ->where('student_id', $studentId)
                    ->where('academic_year_id', $yearId)
                    ->exists();
                if (! $exists) {
                    DB::table('enrollments')->insert([
                        'id' => (string) Str::uuid(),
                        'tenant_id' => $tenantId,
                        'student_id' => $studentId,
                        'class_id' => $classId,
                        'academic_year_id' => $yearId,
                        'status' => 'active',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }

            // 7. Grades
            $graderId = DB::table('users')
                ->where('email', 'admin@demo.school-erp.local')
                ->value('id');

            foreach ($studentIds as $idx => $studentId) {
                foreach ($subjectIds as $code => $subjectId) {
                    $exists = DB::table('grades')
                        ->where('tenant_id', $tenantId)
                        ->where('student_id', $studentId)
                        ->where('subject_id', $subjectId)
                        ->where('term_id', $termId)
                        ->exists();
                    if (! $exists) {
                        DB::table('grades')->insert([
                            'id' => (string) Str::uuid(),
                            'tenant_id' => $tenantId,
                            'student_id' => $studentId,
                            'subject_id' => $subjectId,
                            'term_id' => $termId,
                            'score' => min(20, 13 + $idx * 2),
                            'max_score' => 20,
                            'graded_by_user_id' => $graderId,
                            'created_at' => $now,
                            'updated_at' => $now,
                        ]);
                    }
                }
            }

            // 8. Attendance records
            $statuses = ['present', 'present', 'late'];
            foreach ($studentIds as $idx => $studentId) {
                $exists = DB::table('attendance_records')
                    ->where('tenant_id', $tenantId)
                    ->where('student_id', $studentId)
                    ->where('attendance_date', '2026-12-20')
                    ->exists();
                if (! $exists) {
                    DB::table('attendance_records')->insert([
                        'id' => (string) Str::uuid(),
                        'tenant_id' => $tenantId,
                        'student_id' => $studentId,
                        'timetable_slot_id' => null,
                        'attendance_date' => '2026-12-20',
                        'status' => $statuses[$idx] ?? 'present',
                        'notes' => 'Seeded demo attendance',
                        'created_at' => $now,
                        'updated_at' => $now,
                    ]);
                }
            }
        });
    }
}