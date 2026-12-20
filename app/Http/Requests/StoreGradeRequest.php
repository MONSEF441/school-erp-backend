<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreGradeRequest extends FormRequest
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
            'subject_id' => ['required', 'uuid'],
            'score' => ['required', 'numeric', 'min:0', 'max:20', 'decimal:0,2'],
            'coefficient' => ['sometimes', 'numeric', 'min:0.5', 'max:10', 'decimal:0,2'],
            'assessment_type' => ['required', 'string', 'max:50'],
            'graded_on' => ['required', 'date'],
        ];
    }
}