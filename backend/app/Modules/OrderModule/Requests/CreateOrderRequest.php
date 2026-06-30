<?php

namespace App\Modules\OrderModule\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Create Order Request Validation
 *
 * Validates order creation requests.
 */
class CreateOrderRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        $user = $this->user();
        return $user && ($user->isCustomer() || $user->isAdmin());
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array|string>
     */
    public function rules(): array
    {
        $isAdmin = $this->user()?->isAdmin();

        return [
            'customer_id'        => $isAdmin ? ['required', 'integer', 'exists:customers,id'] : ['nullable'],
            'items'              => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['required', 'integer', 'exists:products,id'],
            'items.*.quantity'   => ['required', 'integer', 'min:1'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
            'notes'              => ['nullable', 'string', 'max:1000'],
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
            'items.required' => 'Order must contain at least one item.',
            'items.array' => 'Items must be an array.',
            'items.min' => 'Order must contain at least one item.',
            'items.*.product_id.required' => 'Product ID is required for each item.',
            'items.*.product_id.exists' => 'Selected product does not exist.',
            'items.*.quantity.required' => 'Quantity is required for each item.',
            'items.*.quantity.min' => 'Quantity must be at least 1.',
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

    /**
     * Configure the validator instance.
     *
     * @param \Illuminate\Validation\Validator $validator
     * @return void
     */
    protected function withValidator($validator): void
    {
        $validator->after(function ($validator) {
            // Custom validation for items
            $items = $this->input('items', []);

            // Check for duplicate products
            $productIds = array_column($items, 'product_id');
            if (count($productIds) !== count(array_unique($productIds))) {
                $validator->errors()->add('items', 'Order cannot contain duplicate products.');
            }

            // Check total items limit
            if (count($items) > 50) {
                $validator->errors()->add('items', 'Order cannot contain more than 50 items.');
            }
        });
    }
}