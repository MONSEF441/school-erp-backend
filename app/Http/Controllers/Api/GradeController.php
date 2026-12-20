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
    protected string $orderBy = 'created_at';
    protected string $orderDirection = 'desc';
    protected array $fillable = [
        'student_id',
        'term_id',
        'subject_id',
        'score',
        'max_score',
        'graded_by_user_id',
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
            'student_id' => [Rule::exists('students', 'id')->where('tenant_id', $tenantId)],
            'term_id' => [Rule::exists('terms', 'id')->where('tenant_id', $tenantId)],
            'subject_id' => [Rule::exists('subjects', 'id')->where('tenant_id', $tenantId)],
            'graded_by_user_id' => ['nullable', Rule::exists('users', 'id')->where('tenant_id', $tenantId)],
        ]);

        $id = (string) Str::uuid();
        $now = now();

        DB::table('grades')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'student_id' => $data['student_id'],
            'term_id' => $data['term_id'],
            'subject_id' => $data['subject_id'],
            'score' => $data['score'],
            'max_score' => $data['max_score'] ?? 20,
            'graded_by_user_id' => $data['graded_by_user_id'] ?? $request->user()?->id,
            'created_at' => $now,
            'updated_at' => $now,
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