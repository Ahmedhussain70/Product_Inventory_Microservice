<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ProductStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * StoreProductRequest — validates the POST /api/v1/products payload.
 */
final class StoreProductRequest extends FormRequest
{
    /**
     * All authenticated users may create products.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for product creation.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'sku'                 => ['required', 'string', 'max:100', 'unique:products,sku'],
            'name'                => ['required', 'string', 'max:255'],
            'description'         => ['nullable', 'string'],
            'price'               => ['required', 'numeric', 'gt:0', 'max:9999999.99'],
            'stock_quantity'      => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['nullable', 'integer', 'min:0'],
            'status'              => ['nullable', 'string', 'in:' . implode(',', ProductStatus::values())],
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
            'sku.required'            => 'A SKU is required.',
            'sku.unique'              => 'This SKU is already in use.',
            'sku.max'                 => 'SKU must not exceed 100 characters.',
            'name.required'           => 'A product name is required.',
            'price.required'          => 'A price is required.',
            'price.gt'                => 'Price must be greater than zero.',
            'stock_quantity.required' => 'Stock quantity is required.',
            'stock_quantity.min'      => 'Stock quantity cannot be negative.',
            'status.in'               => 'Status must be one of: ' . implode(', ', ProductStatus::values()) . '.',
        ];
    }

    /**
     * Return validated data with sensible defaults applied.
     *
     * @return array<string, mixed>
     */
    public function validatedData(): array
    {
        $validated = $this->validated();

        return array_merge([
            'status'              => ProductStatus::Active->value,
            'low_stock_threshold' => config('inventory.low_stock.default_threshold', 10),
        ], $validated);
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
