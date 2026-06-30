<?php

namespace App\Modules\CatalogModule\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Update Product Request Validation
 *
 * Validates product update requests.
 */
class UpdateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        // Only admins can update products
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        $productId = $this->route('id');

        return [
            'sku' => ['sometimes', 'string', 'max:50', 'unique:products,sku,' . $productId],
            'name' => ['sometimes', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['sometimes', 'in:papel_a4,bobines,envelopes,outros'],
            'base_price' => ['sometimes', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'unit' => ['sometimes', 'string', 'max:50'],
            'stock_quantity' => ['sometimes', 'integer', 'min:0'],
            'min_stock_level' => ['sometimes', 'integer', 'min:0'],
            'active' => ['sometimes', 'boolean'],
        ];
    }

    /**
     * Get custom error messages for validator.
     *
     * @return array
     */
    public function messages(): array
    {
        return [
            'sku.unique' => 'The SKU has already been taken.',
            'category.in' => 'The category must be one of: papel_a4, bobines, envelopes, outros.',
            'base_price.regex' => 'The base price format is invalid. Use format: 10.99',
        ];
    }

    /**
     * Handle validation failure.
     *
     * @param Validator $validator
     * @return void
     * @throws HttpResponseException
     */
    protected function failedValidation(Validator $validator): void
    {
        $response = response()->json([
            'error' => [
                'code' => 'VALIDATION_ERROR',
                'message' => 'The given data was invalid.',
                'details' => $validator->errors(),
            ],
            'meta' => [
                'timestamp' => now()->toIso8601String(),
                'request_id' => bin2hex(random_bytes(8)),
            ],
        ], 422);

        throw new HttpResponseException($response);
    }
}