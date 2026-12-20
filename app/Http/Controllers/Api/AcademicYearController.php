<?php

namespace App\Http\Controllers\Api;

use Illuminate\Http\Request;

class AcademicYearController extends TenantCrudController
{
    protected string $table = 'academic_years';
    protected string $orderBy = 'start_date';
    protected string $orderDirection = 'desc';
    protected array $fillable = [
        'name',
        'start_date',
        'end_date',
        'is_current',
    ];

    public function index()
    {
        return $this->listRecords();
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        $data['is_current'] = $data['is_current'] ?? false;

        return $this->storeRecord($request, $data);
    }

    public function update(Request $request, string $id)
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'start_date' => ['sometimes', 'date'],
            'end_date' => ['sometimes', 'date'],
            'is_current' => ['sometimes', 'boolean'],
        ]);

        return $this->updateRecord($id, $data);
    }

    public function destroy(string $id)
    {
        return $this->deleteRecord($id);
    }
}