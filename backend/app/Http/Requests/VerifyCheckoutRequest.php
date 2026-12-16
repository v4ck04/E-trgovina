<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class VerifyCheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // pristup već proverava 'auth:sanctum' middleware
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            'session_id' => ['required', 'string', 'max:255'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'session_id.*' => 'Oznaka plaćanja nedostaje ili nije ispravna.',
        ];
    }
}
