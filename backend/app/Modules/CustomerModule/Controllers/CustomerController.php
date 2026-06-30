<?php

namespace App\Modules\CustomerModule\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CustomerModule\Models\Customer;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        try {
            $query = Customer::with('users')->withCount(['users']);

            if ($request->filled('search')) {
                $search = $request->query('search');
                $query->where(function ($q) use ($search) {
                    $q->where('company_name', 'like', "%{$search}%")
                      ->orWhere('email', 'like', "%{$search}%");
                });
            }

            if ($request->filled('is_active')) {
                $query->where('active', filter_var($request->query('is_active'), FILTER_VALIDATE_BOOLEAN));
            }

            $perPage = min($request->query('per_page', 15), 100);
            $customers = $query->orderBy('company_name')->paginate($perPage);

            return response()->json([
                'data' => $customers->map(fn($c) => $this->formatCustomer($c)),
                'meta' => [
                    'current_page' => $customers->currentPage(),
                    'per_page'     => $customers->perPage(),
                    'total'        => $customers->total(),
                    'last_page'    => $customers->lastPage(),
                ],
                'links' => [
                    'first' => $customers->url(1),
                    'last'  => $customers->url($customers->lastPage()),
                    'prev'  => $customers->previousPageUrl(),
                    'next'  => $customers->nextPageUrl(),
                ],
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'error' => ['code' => 'CUSTOMERS_ERROR', 'message' => 'An error occurred while fetching customers.'],
                'meta'  => ['timestamp' => now()->toIso8601String()],
            ], 500);
        }
    }

    public function checkEmail(Request $request): JsonResponse
    {
        $email = $request->query('email');

        if (!$email) {
            return response()->json(['data' => ['exists' => false, 'customer_id' => null]]);
        }

        $customer = Customer::where('email', $email)->first();

        return response()->json([
            'data' => [
                'exists'      => $customer !== null,
                'customer_id' => $customer?->id,
            ],
        ]);
    }

    public function show(int $id): JsonResponse
    {
        try {
            $customer = Customer::with('users')->findOrFail($id);

            return response()->json([
                'data' => $this->formatCustomer($customer),
                'meta' => ['timestamp' => now()->toIso8601String()],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => ['code' => 'CUSTOMER_NOT_FOUND', 'message' => 'Customer not found.'],
                'meta'  => ['timestamp' => now()->toIso8601String()],
            ], 404);
        }
    }

    public function store(Request $request): JsonResponse
    {
        try {
            $validated = $request->validate([
                'name'          => 'required|string|max:255',
                'tax_id'        => 'required|string|max:50|unique:customers,tax_id',
                'company'       => 'nullable|string|max:255',
                'email'         => 'required|email|max:255',
                'phone'         => 'nullable|string|max:50',
                'address'       => 'nullable|string|max:255',
                'city'          => 'nullable|string|max:100',
                'postal_code'   => 'nullable|string|max:20',
                'country'       => 'nullable|string|max:100',
                'credit_limit'  => 'required|numeric|min:0',
                'payment_terms' => 'nullable|integer|min:0',
                'price_list_id' => 'nullable|integer|exists:price_lists,id',
                'is_active'     => 'boolean',
            ]);

            $customer = Customer::create([
                'company_name'  => $validated['company'] ?? $validated['name'],
                'tax_id'        => $validated['tax_id'],
                'email'         => $validated['email'],
                'phone'         => $validated['phone'] ?? null,
                'address'       => $validated['address'] ?? null,
                'city'          => $validated['city'] ?? null,
                'postal_code'   => $validated['postal_code'] ?? null,
                'country'       => $validated['country'] ?? null,
                'credit_limit'  => $validated['credit_limit'],
                'payment_terms' => $validated['payment_terms'] ?? 30,
                'price_list_id' => $validated['price_list_id'] ?? null,
                'active'        => $validated['is_active'] ?? true,
            ]);

            return response()->json([
                'data' => $this->formatCustomer($customer),
                'meta' => ['timestamp' => now()->toIso8601String(), 'message' => 'Customer created successfully.'],
            ], 201);

        } catch (ValidationException $e) {
            return response()->json([
                'error'  => ['code' => 'VALIDATION_ERROR', 'message' => 'Validation failed.'],
                'errors' => $e->errors(),
                'meta'   => ['timestamp' => now()->toIso8601String()],
            ], 422);
        } catch (\Exception $e) {
            return response()->json([
                'error' => ['code' => 'CUSTOMER_CREATE_ERROR', 'message' => $e->getMessage()],
                'meta'  => ['timestamp' => now()->toIso8601String()],
            ], 500);
        }
    }

    public function updateStatus(Request $request, int $id): JsonResponse
    {
        try {
            $validated = $request->validate([
                'is_active' => 'required|boolean',
            ]);

            $customer = Customer::findOrFail($id);
            $customer->update(['active' => $validated['is_active']]);

            return response()->json([
                'data' => $this->formatCustomer($customer->fresh()),
                'meta' => ['timestamp' => now()->toIso8601String()],
            ]);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => ['code' => 'CUSTOMER_NOT_FOUND', 'message' => 'Customer not found.'],
                'meta'  => ['timestamp' => now()->toIso8601String()],
            ], 404);
        } catch (ValidationException $e) {
            return response()->json([
                'error'  => ['code' => 'VALIDATION_ERROR', 'message' => 'Validation failed.'],
                'errors' => $e->errors(),
                'meta'   => ['timestamp' => now()->toIso8601String()],
            ], 422);
        }
    }

    private function formatCustomer(Customer $customer): array
    {
        return [
            'id'            => $customer->id,
            'name'          => $customer->company_name,
            'company'       => $customer->company_name,
            'tax_id'        => $customer->tax_id,
            'email'         => $customer->email,
            'phone'         => $customer->phone,
            'address'       => $customer->address,
            'city'          => $customer->city,
            'postal_code'   => $customer->postal_code,
            'country'       => $customer->country,
            'credit_limit'  => (float) $customer->credit_limit,
            'credit_used'   => 0.0,
            'payment_terms' => $customer->payment_terms,
            'price_list_id' => $customer->price_list_id,
            'price_list'    => null,
            'is_active'     => $customer->active,
            'users_count'   => $customer->users_count ?? $customer->users->count(),
            'created_at'    => $customer->created_at,
            'updated_at'    => $customer->updated_at,
        ];
    }
}
