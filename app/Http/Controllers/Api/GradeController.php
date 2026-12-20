<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreGradeRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class GradeController extends TenantCrudController
{
    protected string $table = 'grades';
    protected string $orderBy = 'graded_on';
    protected string $orderDirection = 'desc';
    protected array $fillable = [
        'enrollment_id',
        'term_id',
        'subject_id',
        'score',
        'coefficient',
        'assessment_type',
        'graded_on',
    ];

    public function index()
    {
        return $this->listRecords();
    }

    public function store(StoreGradeRequest $request): JsonResponse
    {
        $tenantId = $this->requireTenantId($request);
        $data = $request->validated();

        $request->validate([
            'enrollment_id' => [Rule::exists('enrollments', 'id')->where('tenant_id', $tenantId)],
            'term_id' => [Rule::exists('terms', 'id')->where('tenant_id', $tenantId)],
            'subject_id' => [Rule::exists('subjects', 'id')->where('tenant_id', $tenantId)],
        ]);

        $id = (string) Str::uuid();

        DB::table('grades')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'enrollment_id' => $data['enrollment_id'],
            'term_id' => $data['term_id'],
            'subject_id' => $data['subject_id'],
            'score' => $data['score'],
            'coefficient' => $data['coefficient'] ?? 1.0,
            'assessment_type' => $data['assessment_type'],
            'graded_on' => $data['graded_on'],
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $record = DB::table('grades')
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