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
            'student_id' => ['required', 'uuid'],
            'term_id' => ['required', 'uuid'],
            'subject_id' => ['required', 'uuid'],
            'score' => ['required', 'numeric', 'min:0', 'max:20', 'decimal:0,2'],
            'max_score' => ['sometimes', 'numeric', 'min:1', 'max:100', 'decimal:0,2'],
            'graded_by_user_id' => ['nullable', 'uuid'],
        ];
    }
}