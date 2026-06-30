<?php

namespace App\Modules\CatalogModule\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\CatalogModule\Requests\CreateProductRequest;
use App\Modules\CatalogModule\Requests\UpdateProductRequest;
use App\Modules\CatalogModule\Services\ProductService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * Product Controller
 *
 * Handles product API endpoints.
 */
class ProductController extends Controller
{
    /**
     * Product service instance.
     *
     * @var ProductService
     */
    protected ProductService $productService;

    /**
     * Create a new controller instance.
     *
     * @param ProductService $productService
     */
    public function __construct(ProductService $productService)
    {
        $this->productService = $productService;
    }

    /**
     * List products with filtering and pagination.
     *
     * @param Request $request
     * @return JsonResponse
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $filters = [
                'category' => $request->query('category'),
                'available' => $request->boolean('available', false),
                'search' => $request->query('search'),
                'sort_by' => $request->query('sort_by', 'name'),
                'sort_dir' => $request->query('sort_dir', 'asc'),
            ];

            $user = Auth::guard('sanctum')->user();
            $priceListId = $user && $user->isCustomer() && $user->customer
                ? $user->customer->price_list_id
                : null;

            $perPage = min($request->query('per_page', 15), 100);
            $page = $request->query('page', 1);

            if ($filters['search']) {
                $products = $this->productService->searchProducts($filters['search'], $filters, $priceListId, $perPage);
            } else {
                $products = $this->productService->getProducts($filters, $priceListId, $perPage);
            }

            return response()->json([
                'data' => $products->items(),
                'meta' => [
                    'current_page' => $products->currentPage(),
                    'per_page' => $products->perPage(),
                    'total' => $products->total(),
                    'last_page' => $products->lastPage(),
                    'from' => $products->firstItem(),
                    'to' => $products->lastItem(),
                    'filters' => $filters,
                ],
                'links' => [
                    'first' => $products->url(1),
                    'last' => $products->url($products->lastPage()),
                    'prev' => $products->previousPageUrl(),
                    'next' => $products->nextPageUrl(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'PRODUCTS_ERROR',
                    'message' => 'An error occurred while fetching products.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Get single product details.
     *
     * @param Request $request
     * @param int $id
     * @return JsonResponse
     */
    public function show(Request $request, int $id): JsonResponse
    {
        try {
            $user = Auth::guard('sanctum')->user();
            $priceListId = $user && $user->isCustomer() && $user->customer
                ? $user->customer->price_list_id
                : null;

            $product = $this->productService->getProductDetails($id, $priceListId);

            if (!$product) {
                return response()->json([
                    'error' => [
                        'code' => 'PRODUCT_NOT_FOUND',
                        'message' => 'The requested product does not exist.',
                    ],
                    'meta' => [
                        'timestamp' => now()->toIso8601String(),
                    ],
                ], 404);
            }

            return response()->json([
                'data' => $product,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_ERROR',
                    'message' => 'An error occurred while fetching product details.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Create new product (Admin only).
     *
     * @param CreateProductRequest $request
     * @return JsonResponse
     */
    public function store(CreateProductRequest $request): JsonResponse
    {
        try {
            $product = $this->productService->createProduct($request->validated());

            return response()->json([
                'data' => $product->toArray(),
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_CREATE_ERROR',
                    'message' => 'An error occurred while creating the product.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Update existing product (Admin only).
     *
     * @param UpdateProductRequest $request
     * @param int $id
     * @return JsonResponse
     */
    public function update(UpdateProductRequest $request, int $id): JsonResponse
    {
        try {
            $product = $this->productService->updateProduct($id, $request->validated());

            return response()->json([
                'data' => $product->toArray(),
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Illuminate\Database\Eloquent\ModelNotFoundException $e) {
            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_NOT_FOUND',
                    'message' => 'The requested product does not exist.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 404);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'PRODUCT_UPDATE_ERROR',
                    'message' => 'An error occurred while updating the product.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Get low stock products (Admin only).
     *
     * @return JsonResponse
     */
    public function lowStock(): JsonResponse
    {
        try {
            $products = $this->productService->getLowStockProducts();

            return response()->json([
                'data' => $products->toArray(),
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                    'count' => $products->count(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'INVENTORY_ERROR',
                    'message' => 'An error occurred while fetching inventory data.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Get inventory summary (Admin only).
     *
     * @return JsonResponse
     */
    public function inventorySummary(): JsonResponse
    {
        try {
            $summary = $this->productService->getInventorySummary();

            return response()->json([
                'data' => $summary,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'INVENTORY_ERROR',
                    'message' => 'An error occurred while fetching inventory summary.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }

    /**
     * Get available product categories.
     *
     * @return JsonResponse
     */
    public function categories(): JsonResponse
    {
        try {
            $categories = $this->productService->getCategories();

            return response()->json([
                'data' => $categories,
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 200);

        } catch (\Exception $e) {
            return response()->json([
                'error' => [
                    'code' => 'CATEGORIES_ERROR',
                    'message' => 'An error occurred while fetching categories.',
                ],
                'meta' => [
                    'timestamp' => now()->toIso8601String(),
                ],
            ], 500);
        }
    }
}