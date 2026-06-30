<?php

namespace App\Modules\CatalogModule\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Create Product Request Validation
 *
 * Validates product creation requests.
 */
class CreateProductRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        // Only admins can create products
        return $this->user()?->isAdmin() ?? false;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        return [
            'sku' => ['required', 'string', 'max:50', 'unique:products,sku'],
            'name' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:1000'],
            'category' => ['required', 'in:papel_a4,bobines,envelopes,outros'],
            'base_price' => ['required', 'numeric', 'min:0', 'regex:/^\d+(\.\d{1,2})?$/'],
            'unit' => ['required', 'string', 'max:50'],
            'stock_quantity' => ['required', 'integer', 'min:0'],
            'min_stock_level' => ['required', 'integer', 'min:0'],
            'active' => ['boolean'],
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
            'sku.required' => 'The SKU field is required.',
            'sku.unique' => 'The SKU has already been taken.',
            'name.required' => 'The product name field is required.',
            'category.required' => 'The category field is required.',
            'category.in' => 'The category must be one of: papel_a4, bobines, envelopes, outros.',
            'base_price.required' => 'The base price field is required.',
            'base_price.numeric' => 'The base price must be a number.',
            'base_price.regex' => 'The base price format is invalid. Use format: 10.99',
            'stock_quantity.required' => 'The stock quantity field is required.',
            'stock_quantity.min' => 'The stock quantity must be at least 0.',
            'min_stock_level.required' => 'The minimum stock level field is required.',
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