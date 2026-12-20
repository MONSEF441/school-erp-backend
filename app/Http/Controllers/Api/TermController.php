<?php

namespace App\Http\Controllers\Api;

use App\Services\AcademicTermService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class TermController extends TenantCrudController
{
    protected string $table = 'terms';
    protected string $orderBy = 'start_date';
    protected string $orderDirection = 'desc';
    protected array $fillable = [
        'academic_year_id',
        'name',
        'start_date',
        'end_date',
        'is_current',
    ];

    public function __construct(
        private readonly AcademicTermService $termService
    ) {}

    public function index()
    {
        return $this->listRecords();
    }

    public function store(Request $request)
    {
        $tenantId = $this->requireTenantId($request);

        $data = $request->validate([
            'academic_year_id' => [
                'required',
                'uuid',
                Rule::exists('academic_years', 'id')
                    ->where('tenant_id', $tenantId),
            ],
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        $data['is_current'] = (bool) ($data['is_current'] ?? false);

        $this->termService->assertNoOverlap(
            tenantId: $tenantId,
            academicYearId: $data['academic_year_id'],
            startsOn: $data['start_date'],
            endsOn: $data['end_date'],
        );

        $response = $this->storeRecord($request, $data);

        if ($data['is_current']) {
            $createdId = $this->extractId($response);
            if ($createdId !== null) {
                $this->termService->setCurrentTerm($tenantId, $createdId);
            }
        }

        return $response;
    }

    public function update(Request $request, string $id)
    {
        $tenantId = $this->requireTenantId($request);

        $existing = DB::table('terms')
            ->where('tenant_id', $tenantId)
            ->where('id', $id)
            ->first();

        if (! $existing) {
            abort(404, 'Term not found for this tenant.');
        }

        $data = $request->validate([
            'academic_year_id' => [
                'sometimes',
                'uuid',
                Rule::exists('academic_years', 'id')
                    ->where('tenant_id', $tenantId),
            ],
            'name' => ['sometimes', 'string', 'max:255'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date', 'after_or_equal:start_date'],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        $academicYearId = $data['academic_year_id'] ?? $existing->academic_year_id;
        $startDate = $data['start_date'] ?? $existing->start_date;
        $endDate = $data['end_date'] ?? $existing->end_date;

        $this->termService->assertNoOverlap(
            tenantId: $tenantId,
            academicYearId: $academicYearId,
            startsOn: $startDate,
            endsOn: $endDate,
            ignoreTermId: $id,
        );

        $response = $this->updateRecord($id, $data);

        if (! empty($data['is_current'])) {
            $this->termService->setCurrentTerm($tenantId, $id);
        }

        return $response;
    }

    public function destroy(string $id)
    {
        return $this->deleteRecord($id);
    }

    public function setCurrent(Request $request, string $id): JsonResponse
    {
        $tenantId = $this->requireTenantId($request);

        $term = $this->termService->setCurrentTerm($tenantId, $id);

        return response()->json(['data' => $term]);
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

    private function extractId(mixed $response): ?string
    {
        if (! $response instanceof JsonResponse) {
            return null;
        }

        $payload = $response->getData(true);

        return $payload['data']['id'] ?? $payload['id'] ?? null;
    }
}