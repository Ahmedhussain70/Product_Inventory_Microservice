<?php

declare(strict_types=1);

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * AdjustStockRequest — validates the POST /api/v1/products/{id}/stock payload.
 *
 * Expected body:
 * {
 *   "type": "increment" | "decrement",
 *   "quantity": 1..n
 * }
 */
final class AdjustStockRequest extends FormRequest
{
    /**
     * All authenticated users may adjust stock.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for stock adjustment.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'type'     => ['required', 'string', 'in:increment,decrement'],
            'quantity' => ['required', 'integer', 'min:1'],
        ];
    }

    /**
     * Custom error messages.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'type.required'     => 'Stock adjustment type is required.',
            'type.in'           => 'Type must be either "increment" or "decrement".',
            'quantity.required' => 'Quantity is required.',
            'quantity.integer'  => 'Quantity must be a whole number.',
            'quantity.min'      => 'Quantity must be at least 1.',
        ];
    }

    /**
     * Override failed validation to return the standard API error envelope.
     *
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): never
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors()->toArray(),
            ], 422)
        );
    }
}
