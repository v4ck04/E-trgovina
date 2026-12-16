<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // pristup već proverava 'auth:sanctum' middleware
    }

    /**
     * Cena se namerno ne prima: čita se iz baze (App\Actions\CreateOrder).
     *
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        return [
            // Stripe Checkout prima najviše 100 različitih stavki.
            'items' => ['required', 'array', 'list', 'max:100'],
            'items.*.product_id' => ['required', 'integer', 'distinct'],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'items.required' => 'Korpa je prazna.',
            'items.max' => 'U korpi može biti najviše 100 različitih proizvoda.',
            'items.*.product_id.distinct' => 'Isti proizvod je naveden više puta.',
            'items.*.quantity.min' => 'Količina mora biti najmanje 1.',
        ];
    }
}
