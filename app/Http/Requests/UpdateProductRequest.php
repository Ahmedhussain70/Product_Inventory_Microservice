<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ProductStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * UpdateProductRequest — validates the PUT /api/v1/products/{id} payload.
 *
 * SKU uniqueness is validated while ignoring the current product's own SKU
 * to allow "no-change" updates.
 */
final class UpdateProductRequest extends FormRequest
{
    /**
     * All authenticated users may update products.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for product update.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        // Retrieve the product ID from the route to exclude from uniqueness check
        $productId = $this->route('id');

        return [
            'sku'                 => ['sometimes', 'required', 'string', 'max:100', "unique:products,sku,{$productId},id,deleted_at,NULL"],
            'name'                => ['sometimes', 'required', 'string', 'max:255'],
            'description'         => ['nullable', 'string'],
            'price'               => ['sometimes', 'required', 'numeric', 'gt:0', 'max:9999999.99'],
            'stock_quantity'      => ['sometimes', 'required', 'integer', 'min:0'],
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
            'sku.unique'              => 'This SKU is already used by another product.',
            'sku.max'                 => 'SKU must not exceed 100 characters.',
            'name.required'           => 'A product name is required.',
            'price.gt'                => 'Price must be greater than zero.',
            'stock_quantity.min'      => 'Stock quantity cannot be negative.',
            'status.in'               => 'Status must be one of: ' . implode(', ', ProductStatus::values()) . '.',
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
