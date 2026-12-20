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
            'student_id' => ['required', 'uuid'],
            'timetable_slot_id' => ['nullable', 'uuid'],
            'attendance_date' => ['required', 'date'],
            'status' => ['required', 'string', Rule::in(['present', 'absent', 'late', 'excused'])],
            'notes' => ['nullable', 'string', 'max:500'],
        ];
    }
}