<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class ResetPasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => [
                'required',
                'email:rfc,dns',
            ],
            'reset_token' => [
                'required',
                'string',
            ],
            'password' => [
                'required',
                'string',
                'min:8',
            ],
            'password_confirmation' => [
                'required',
                'min:8',
                'same:password',
            ],
        ];
    }
}
