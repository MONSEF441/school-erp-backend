<?php

namespace App\Http\Controllers\Api;

use App\Http\Requests\StoreAttendanceRecordRequest;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class AttendanceController extends TenantCrudController
{
    protected string $table = 'attendance_records';
    protected string $orderBy = 'recorded_on';
    protected string $orderDirection = 'desc';
    protected array $fillable = [
        'enrollment_id',
        'term_id',
        'recorded_on',
        'status',
        'minutes_late',
        'note',
    ];

    public function index()
    {
        return $this->listRecords();
    }

    public function store(StoreAttendanceRecordRequest $request): JsonResponse
    {
        $tenantId = $this->requireTenantId($request);
        $data = $request->validated();

        $request->validate([
            'enrollment_id' => [Rule::exists('enrollments', 'id')->where('tenant_id', $tenantId)],
            'term_id' => [Rule::exists('terms', 'id')->where('tenant_id', $tenantId)],
        ]);

        $id = (string) Str::uuid();

        DB::table('attendance_records')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'enrollment_id' => $data['enrollment_id'],
            'term_id' => $data['term_id'],
            'recorded_on' => $data['recorded_on'],
            'status' => $data['status'],
            'minutes_late' => $data['minutes_late'] ?? null,
            'note' => $data['note'] ?? null,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $record = DB::table('attendance_records')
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