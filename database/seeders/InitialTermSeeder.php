<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class InitialTermSeeder extends Seeder
{
    public function run(): void
    {
        $tenant = DB::table('tenants')->orderBy('created_at')->first();
        if (! $tenant) {
            $this->command?->warn('No tenant found; skipping InitialTermSeeder.');
            return;
        }

        $academicYear = DB::table('academic_years')
            ->where('tenant_id', $tenant->id)
            ->orderByDesc('is_current')
            ->orderByDesc('start_date')
            ->first();

        if (! $academicYear) {
            $this->command?->warn("No academic_year found for tenant {$tenant->id}; skipping InitialTermSeeder.");
            return;
        }

        $startDate = $academicYear->start_date;
        $endDate = min(
            $academicYear->end_date,
            date('Y-m-d', strtotime($startDate . ' +6 months -1 day'))
        );
        if ($endDate < $startDate) {
            $endDate = $academicYear->end_date;
        }

        DB::transaction(function () use ($tenant, $academicYear, $startDate, $endDate) {
            // Set RLS tenant context for the transaction (matches tenant_isolation_policy session vars)
            DB::statement("SELECT set_config('app.current_tenant_id', ?, true)", [$tenant->id]);

            $existing = DB::table('terms')
                ->where('tenant_id', $tenant->id)
                ->where('academic_year_id', $academicYear->id)
                ->where('name', 'Semestre 1')
                ->first();

            if (! $existing) {
                DB::table('terms')->insert([
                    'id' => (string) Str::uuid(),
                    'tenant_id' => $tenant->id,
                    'academic_year_id' => $academicYear->id,
                    'name' => 'Semestre 1',
                    'start_date' => $startDate,
                    'end_date' => $endDate,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }
        });
    }
}   