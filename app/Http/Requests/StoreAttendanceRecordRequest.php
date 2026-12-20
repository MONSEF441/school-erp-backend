<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAttendanceRecordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'enrollment_id' => ['required', 'uuid'],
            'term_id' => ['required', 'uuid'],
            'recorded_on' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in(['present', 'absent', 'late', 'excused'])],
            'minutes_late' => ['nullable', 'integer', 'min:0', 'max:300'],
            'note' => ['nullable', 'string', 'max:500'],
        ];
    }
}