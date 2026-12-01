<?php

namespace App\Http\Requests\Event;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EventUpdateRequest extends FormRequest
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
            'title' => [
                'sometimes',
                'required',
                'string',
                'max:255',
            ],

            'description' => [
                'sometimes',
                'nullable',
                'string',
            ],

            'location' => [
                'sometimes',
                'nullable',
                'string',
                'max:255',
            ],

            'date' => [
                'sometimes',
                'required',
                'date',
                'after_or_equal:today',
            ],

            'time' => [
                'sometimes',
                'required',
                'date_format:H:i',
            ],

            'reminder' => [
                'sometimes',
                'required',
                Rule::in([
                    'immediately',
                    '1_hour',
                    '2_hours',
                    '1_day',
                ]),
            ],

            'invite_users' => [
                'sometimes',
                'array',
            ],

            'invite_users.*' => [
                'required',
                'integer',
                'distinct',
                Rule::exists('users', 'id')
                    ->where('is_active', true),
            ],
        ];
    }
}
