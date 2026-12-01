<?php

namespace App\Http\Requests\Leave;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class LeaveUpdateRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'leave_type' => [
                'sometimes',
                'in:sick,casual',
            ],

            'duration' => [
                'sometimes',
                'in:single,multiple',
            ],

            'from_date' => [
                'sometimes',
                'date',
            ],

            'to_date' => [
                'sometimes',
                'date',
                'after_or_equal:from_date',
            ],

            'reason' => [
                'sometimes',
                'string',
            ],
        ];
    }
}
