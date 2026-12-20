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
    protected string $orderBy = 'attendance_date';
    protected string $orderDirection = 'desc';
    protected array $fillable = [
        'student_id',
        'timetable_slot_id',
        'attendance_date',
        'status',
        'notes',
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
            'student_id' => [Rule::exists('students', 'id')->where('tenant_id', $tenantId)],
            'timetable_slot_id' => ['nullable', Rule::exists('timetable_slots', 'id')->where('tenant_id', $tenantId)],
        ]);

        $id = (string) Str::uuid();
        $now = now();

        DB::table('attendance_records')->insert([
            'id' => $id,
            'tenant_id' => $tenantId,
            'student_id' => $data['student_id'],
            'timetable_slot_id' => $data['timetable_slot_id'] ?? null,
            'attendance_date' => $data['attendance_date'],
            'status' => $data['status'],
            'notes' => $data['notes'] ?? null,
            'created_at' => $now,
            'updated_at' => $now,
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