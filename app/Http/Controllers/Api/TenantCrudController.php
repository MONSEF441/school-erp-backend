<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TenantCrudController extends Controller
{
    protected string $table = '';
    protected string $orderBy = 'created_at';
    protected string $orderDirection = 'desc';
    protected array $fillable = [];

    protected function listRecords()
    {
        return response()->json(
            DB::table($this->table)
                ->orderBy($this->orderBy, $this->orderDirection)
                ->get()
        );
    }

    protected function storeRecord(Request $request, array $data)
    {
        $tenantId = app()->bound('tenant_id')
            ? app('tenant_id')
            : $request->user()->tenant_id;

        $id = (string) Str::uuid();
        $now = now();

        $row = array_merge(
            array_intersect_key($data, array_flip($this->fillable)),
            [
                'id' => $id,
                'tenant_id' => $tenantId,
                'created_at' => $now,
                'updated_at' => $now,
            ]
        );

        DB::table($this->table)->insert($row);

        return response()->json(
            DB::table($this->table)->where('id', $id)->first(),
            201
        );
    }

    protected function updateRecord(string $id, array $data)
    {
        abort_unless(Str::isUuid($id), 404);

        $payload = array_intersect_key($data, array_flip($this->fillable));
        if ($payload === []) {
            return response()->json(['message' => 'No fields to update'], 422);
        }

        $payload['updated_at'] = now();

        $updated = DB::table($this->table)
            ->where('id', $id)
            ->update($payload);

        abort_if($updated === 0, 404);

        return response()->json(
            DB::table($this->table)->where('id', $id)->first()
        );
    }

    protected function deleteRecord(string $id)
    {
        abort_unless(Str::isUuid($id), 404);

        $deleted = DB::table($this->table)->where('id', $id)->delete();
        abort_if($deleted === 0, 404);

        return response()->noContent();
    }
}