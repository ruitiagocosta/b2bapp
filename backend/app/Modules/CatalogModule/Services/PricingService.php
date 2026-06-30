<?php

namespace App\Modules\CatalogModule\Services;

use App\Modules\CatalogModule\Models\Product;
use App\Modules\CatalogModule\Repositories\Contracts\ProductRepositoryInterface;
use App\Modules\CustomerModule\Models\Customer;

/**
 * Pricing Service
 *
 * Handles B2B pricing logic and customer-specific pricing.
 */
class PricingService
{
    /**
     * Product repository instance.
     *
     * @var ProductRepositoryInterface
     */
    protected ProductRepositoryInterface $productRepository;

    /**
     * Create a new pricing service instance.
     *
     * @param ProductRepositoryInterface $productRepository
     */
    public function __construct(ProductRepositoryInterface $productRepository)
    {
        $this->productRepository = $productRepository;
    }

    /**
     * Get product price for customer.
     *
     * @param Product $product
     * @param Customer|int|null $customer  Customer model or raw price_list_id
     * @return array
     */
    public function getProductPrice(Product $product, Customer|int|null $customer = null): array
    {
        $priceListId = $customer instanceof Customer ? $customer->price_list_id : $customer;
        $effectivePrice = $product->getEffectivePrice($priceListId);
        $basePrice = $product->base_price;

        return [
            'base_price' => (float) $basePrice,
            'customer_price' => (float) $effectivePrice,
            'discount_percentage' => $this->calculateDiscountPercentage($basePrice, $effectivePrice),
            'savings' => (float) ($basePrice - $effectivePrice),
            'price_list_id' => $priceListId,
            'price_list_name' => $this->getPriceListName($priceListId),
        ];
    }

    /**
     * Get pricing for multiple products.
     *
     * @param array $products
     * @param Customer|int|null $customer  Customer model or raw price_list_id
     * @return array
     */
    public function getProductsPricing(array $products, Customer|int|null $customer = null): array
    {
        $pricing = [];

        foreach ($products as $product) {
            $pricing[$product->id] = $this->getProductPrice($product, $customer);
        }

        return $pricing;
    }

    /**
     * Calculate order total with customer pricing.
     *
     * @param array $items [['product_id' => int, 'quantity' => int], ...]
     * @param Customer $customer
     * @return array
     */
    public function calculateOrderTotal(array $items, Customer $customer): array
    {
        $totalAmount = 0;
        $itemDetails = [];

        foreach ($items as $item) {
            $product = $this->productRepository->find($item['product_id']);
            if (!$product) {
                continue;
            }

            $pricing = $this->getProductPrice($product, $customer);
            $unitPrice = $pricing['customer_price'];
            $quantity = $item['quantity'];
            $subtotal = $unitPrice * $quantity;

            $itemDetails[] = [
                'product_id' => $product->id,
                'sku' => $product->sku,
                'name' => $product->name,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'subtotal' => $subtotal,
                'pricing_info' => $pricing,
            ];

            $totalAmount += $subtotal;
        }

        return [
            'items' => $itemDetails,
            'total_amount' => $totalAmount,
            'currency' => 'EUR',
        ];
    }

    /**
     * Check if order total exceeds customer credit limit.
     *
     * @param float $orderTotal
     * @param Customer $customer
     * @return bool
     */
    public function exceedsCreditLimit(float $orderTotal, Customer $customer): bool
    {
        return $orderTotal > $customer->credit_limit;
    }

    /**
     * Get available credit for customer.
     *
     * @param Customer $customer
     * @param float $currentOrdersTotal
     * @return array
     */
    public function getAvailableCredit(Customer $customer, float $currentOrdersTotal = 0): array
    {
        $usedCredit = $currentOrdersTotal;
        $availableCredit = $customer->credit_limit - $usedCredit;

        return [
            'credit_limit' => (float) $customer->credit_limit,
            'used_credit' => $usedCredit,
            'available_credit' => max(0, $availableCredit),
            'utilization_percentage' => ($customer->credit_limit > 0)
                ? round(($usedCredit / $customer->credit_limit) * 100, 2)
                : 0,
        ];
    }

    /**
     * Calculate discount percentage.
     *
     * @param float $basePrice
     * @param float $customerPrice
     * @return float
     */
    protected function calculateDiscountPercentage(float $basePrice, float $customerPrice): float
    {
        if ($basePrice <= 0) {
            return 0;
        }

        $discount = (($basePrice - $customerPrice) / $basePrice) * 100;
        return round(max(0, $discount), 2);
    }

    /**
     * Get price list name by ID.
     *
     * @param int|null $priceListId
     * @return string
     */
    protected function getPriceListName(?int $priceListId): string
    {
        if (!$priceListId) {
            return 'Base Price';
        }

        $priceLists = [
            1 => 'Standard',
            2 => 'Gold',
            3 => 'Platinum',
        ];

        return $priceLists[$priceListId] ?? 'Unknown';
    }

    /**
     * Get price tier benefits.
     *
     * @param int $priceListId
     * @return array
     */
    public function getPriceTierBenefits(int $priceListId): array
    {
        return match($priceListId) {
            1 => [ // STANDARD
                'name' => 'Standard',
                'discount_range' => '0-5%',
                'payment_terms' => 'Standard',
                'priority' => 'Low',
            ],
            2 => [ // GOLD
                'name' => 'Gold',
                'discount_range' => '5-15%',
                'payment_terms' => 'Extended (30-45 days)',
                'priority' => 'Medium',
            ],
            3 => [ // PLATINUM
                'name' => 'Platinum',
                'discount_range' => '15-25%',
                'payment_terms' => 'Flexible (45-60 days)',
                'priority' => 'High',
            ],
            default => [
                'name' => 'Unknown',
                'discount_range' => 'N/A',
                'payment_terms' => 'Standard',
                'priority' => 'Low',
            ],
        };
    }
}