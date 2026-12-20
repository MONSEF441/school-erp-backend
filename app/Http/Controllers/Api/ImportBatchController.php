<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class ImportBatchController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $tenantId = $this->requireTenantId($request);

        $batches = DB::table('import_batches')
            ->where('tenant_id', $tenantId)
            ->orderByDesc('created_at')
            ->paginate(25);

        return response()->json($batches);
    }

    public function show(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->requireTenantId($request);

        $batch = DB::table('import_batches')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (! $batch) {
            return response()->json(['message' => 'Import batch not found.'], 404);
        }

        return response()->json(['data' => $batch]);
    }

    public function store(Request $request): JsonResponse
    {
        $tenantId = $this->requireTenantId($request);

        $data = $request->validate([
            'entity_type' => ['required', 'string', 'max:60'],
            'source_filename' => ['required', 'string', 'max:255'],
            'idempotency_key' => ['nullable', 'string', 'max:120'],
        ]);

        $rawKey = $request->header('Idempotency-Key') ?? ($data['idempotency_key'] ?? null);
        $idempotencyKey = is_string($rawKey) && trim($rawKey) !== '' ? trim($rawKey) : null;

        if ($idempotencyKey !== null) {
            $existing = $this->findByIdempotencyKey($tenantId, $idempotencyKey);

            if ($existing) {
                return response()->json([
                    'data' => $existing,
                    'idempotent_replay' => true,
                ], 200);
            }
        }

        $id = (string) Str::uuid();
        $extension = strtolower(pathinfo($data['source_filename'], PATHINFO_EXTENSION));
        $sourceType = in_array($extension, ['csv', 'xlsx'], true) ? $extension : 'csv';
        $now = now();

        try {
            DB::table('import_batches')->insert([
                'id' => $id,
                'tenant_id' => $tenantId,
                'uploaded_by_user_id' => $request->user()?->id,
                'source_type' => $sourceType,
                'idempotency_key' => $idempotencyKey,
                'status' => 'pending',
                'total_rows' => 0,
                'processed_rows' => 0,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
        } catch (QueryException $e) {
            $sqlState = $e->errorInfo[0] ?? null;

            if ($idempotencyKey !== null && $sqlState === '23505') {
                $existing = $this->findByIdempotencyKey($tenantId, $idempotencyKey);

                if ($existing) {
                    return response()->json([
                        'data' => $existing,
                        'idempotent_replay' => true,
                    ], 200);
                }
            }

            throw $e;
        }

        $batch = DB::table('import_batches')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        return response()->json(['data' => $batch], 201);
    }

    private function findByIdempotencyKey(string $tenantId, string $key): ?object
    {
        return DB::table('import_batches')
            ->where('tenant_id', $tenantId)
            ->where('idempotency_key', $key)
            ->first();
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