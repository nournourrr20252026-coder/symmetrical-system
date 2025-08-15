<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyCodeRequest extends FormRequest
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
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'session' => [
                'required',
                'string',
                'size:32'
            ],
            'code' => [
                'required',
                'string',
                'size:6',
                'regex:/^[0-9]{6}$/'
            ]
        ];
    }

    /**
     * Get custom error messages for validation rules.
     */
    public function messages(): array
    {
        return [
            'session.required' => 'Session ID is required',
            'session.string' => 'Session ID must be a string',
            'session.size' => 'Invalid session ID format',
            'code.required' => 'Verification code is required',
            'code.string' => 'Verification code must be a string',
            'code.size' => 'Verification code must be exactly 6 digits',
            'code.regex' => 'Verification code must contain only numbers'
        ];
    }
}
