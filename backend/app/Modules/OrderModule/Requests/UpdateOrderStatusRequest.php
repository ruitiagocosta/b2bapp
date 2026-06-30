<?php

namespace App\Modules\OrderModule\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

/**
 * Update Order Status Request Validation
 *
 * Validates order status update requests.
 */
class UpdateOrderStatusRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     *
     * @return bool
     */
    public function authorize(): bool
    {
        // Only admins can update order status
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
            'status' => ['required', 'in:draft,submitted,approved,processing,shipped,cancelled,rejected'],
            'reason' => ['nullable', 'string', 'max:500'],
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
            'status.required' => 'Status field is required.',
            'status.in' => 'Status must be one of: draft, submitted, approved, processing, shipped, cancelled, rejected.',
            'reason.max' => 'Reason cannot exceed 500 characters.',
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
