<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AcademicTermService
{
    public function assertNoOverlap(
        string $tenantId,
        string $academicYearId,
        string $startsOn,
        string $endsOn,
        ?string $ignoreTermId = null
    ): void {
        if ($endsOn < $startsOn) {
            throw ValidationException::withMessages([
                'ends_on' => ['Term end date must be on or after the start date.'],
            ]);
        }

        $query = DB::table('terms')
            ->where('tenant_id', $tenantId)
            ->where('academic_year_id', $academicYearId)
            ->where('starts_on', '<=', $endsOn)
            ->where('ends_on', '>=', $startsOn);

        if ($ignoreTermId !== null) {
            $query->where('id', '!=', $ignoreTermId);
        }

        if ($query->exists()) {
            throw ValidationException::withMessages([
                'starts_on' => ['Term dates overlap with an existing term in this academic year.'],
            ]);
        }
    }

    public function setCurrentTerm(string $tenantId, string $termId): object
    {
        return DB::transaction(function () use ($tenantId, $termId) {
            $term = DB::table('terms')
                ->where('tenant_id', $tenantId)
                ->where('id', $termId)
                ->lockForUpdate()
                ->first();

            if (! $term) {
                abort(404, 'Term not found for this tenant.');
            }

            DB::table('terms')
                ->where('tenant_id', $tenantId)
                ->where('academic_year_id', $term->academic_year_id)
                ->update(['is_current' => false]);

            DB::table('terms')
                ->where('tenant_id', $tenantId)
                ->where('id', $termId)
                ->update(['is_current' => true]);

            return DB::table('terms')
                ->where('tenant_id', $tenantId)
                ->where('id', $termId)
                ->first();
        });
    }
}