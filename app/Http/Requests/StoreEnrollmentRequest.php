<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEnrollmentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'student_id' => ['required', 'uuid'],
            'academic_year_id' => ['required', 'uuid'],
            'class_id' => ['required', 'uuid'],
            'status' => ['sometimes', 'string', Rule::in(['active', 'transferred', 'withdrawn', 'graduated'])],
        ];
    }
}