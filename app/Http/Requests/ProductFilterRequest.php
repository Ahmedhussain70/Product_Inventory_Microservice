<?php

declare(strict_types=1);

namespace App\Http\Requests;

use App\Enums\ProductStatus;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * ProductFilterRequest — validates query parameters for GET /api/v1/products.
 *
 * Accepted query parameters:
 *  - search    (string)        : partial SKU or name search
 *  - status    (string)        : active | inactive | discontinued
 *  - sort_by   (string)        : name | price | stock_quantity | created_at
 *  - sort_dir  (string)        : asc | desc
 *  - per_page  (integer 1–100) : items per page
 *  - page      (integer >= 1)  : page number
 */
final class ProductFilterRequest extends FormRequest
{
    /**
     * All users may filter the product list.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Validation rules for query parameters.
     *
     * @return array<string, list<mixed>>
     */
    public function rules(): array
    {
        return [
            'search'   => ['nullable', 'string', 'max:255'],
            'status'   => ['nullable', 'string', 'in:' . implode(',', ProductStatus::values())],
            'sort_by'  => ['nullable', 'string', 'in:name,price,stock_quantity,created_at'],
            'sort_dir' => ['nullable', 'string', 'in:asc,desc'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:100'],
            'page'     => ['nullable', 'integer', 'min:1'],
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
            'status.in'   => 'Status must be one of: ' . implode(', ', ProductStatus::values()) . '.',
            'sort_by.in'  => 'sort_by must be one of: name, price, stock_quantity, created_at.',
            'sort_dir.in' => 'sort_dir must be either "asc" or "desc".',
            'per_page.max'=> 'per_page cannot exceed 100.',
        ];
    }

    /**
     * Cast the status string to a ProductStatus enum instance after validation.
     *
     * @return array<string, mixed>
     */
    public function filters(): array
    {
        $data = $this->validated();

        if (! empty($data['status'])) {
            $data['status'] = ProductStatus::from($data['status']);
        }

        return $data;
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
