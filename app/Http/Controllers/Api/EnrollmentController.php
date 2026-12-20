<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreEnrollmentRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class EnrollmentController extends TenantCrudController
{
    protected string $table = 'enrollments';
    protected string $orderBy = 'enrolled_on';
    protected string $orderDirection = 'desc';
    protected array $fillable = [
        'student_id',
        'academic_year_id',
        'class_section_id',
        'enrolled_on',
        'status',
    ];

    public function index()
    {
        return $this->listRecords();
    }

    public function store(StoreEnrollmentRequest $request): JsonResponse
    {
        $tenantId = $this->requireTenantId($request);
        $data = $request->validated();

        $request->validate([
            'student_id' => [Rule::exists('students', 'id')->where('tenant_id', $tenantId)],
            'academic_year_id' => [Rule::exists('academic_years', 'id')->where('tenant_id', $tenantId)],
            'class_section_id' => [Rule::exists('class_sections', 'id')->where('tenant_id', $tenantId)],
        ]);

        $id = (string) Str::uuid();

        DB::table('enrollments')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'student_id' => $data['student_id'],
            'academic_year_id' => $data['academic_year_id'],
            'class_section_id' => $data['class_section_id'],
            'enrolled_on' => $data['enrolled_on'],
            'status' => $data['status'] ?? 'active',
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $record = DB::table('enrollments')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        return response()->json(['data' => $record], 201);
    }

    public function destroy(string $id)
    {
        return $this->deleteRecord($id);
    }

    private function requireTenantId(Request $request): string
    {
        $tenantId = app()->bound('tenant_id')
            ? (string) app('tenant_id')
            : (string) $request->attributes->get('tenant_id');

        if ($tenantId === '') {
            abort(400, 'Tenant context is required.');
        }

        return $tenantId;
    }
}