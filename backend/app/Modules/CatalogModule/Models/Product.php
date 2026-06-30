<?php

namespace App\Modules\CatalogModule\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Modules\CatalogModule\Models\PriceListItem;
use App\Modules\CatalogModule\Models\StockMovement;

/**
 * Product Model
 *
 * Represents products in the B2B catalog with pricing and inventory.
 */
class Product extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'products';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'sku',
        'name',
        'description',
        'category',
        'base_price',
        'unit',
        'stock_quantity',
        'min_stock_level',
        'active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'base_price' => 'decimal:2',
        'stock_quantity' => 'integer',
        'min_stock_level' => 'integer',
        'active' => 'boolean',
    ];

    /**
     * Get the price list items for the product.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function priceListItems()
    {
        return $this->hasMany(PriceListItem::class);
    }

    /**
     * Get the stock movements for the product.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function stockMovements()
    {
        return $this->hasMany(StockMovement::class);
    }

    /**
     * Scope to only include active products.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }

    /**
     * Scope to only include available products (in stock).
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeAvailable($query)
    {
        return $query->where('stock_quantity', '>', 0);
    }

    /**
     * Scope to filter by category.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $category
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByCategory($query, string $category)
    {
        return $query->where('category', $category);
    }

    /**
     * Scope to search products by name or SKU.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param string $search
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeSearch($query, string $search)
    {
        return $query->where(function ($q) use ($search) {
            $q->where('name', 'like', "%{$search}%")
              ->orWhere('sku', 'like', "%{$search}%")
              ->orWhere('description', 'like', "%{$search}%");
        });
    }

    /**
     * Check if product is in stock.
     *
     * @param int $quantity
     * @return bool
     */
    public function isInStock(int $quantity = 1): bool
    {
        return $this->stock_quantity >= $quantity;
    }

    /**
     * Check if product is low on stock.
     *
     * @return bool
     */
    public function isLowStock(): bool
    {
        return $this->stock_quantity <= $this->min_stock_level;
    }

    /**
     * Get product availability status.
     *
     * @return string
     */
    public function getAvailabilityStatus(): string
    {
        if (!$this->active) {
            return 'inactive';
        }

        if ($this->stock_quantity <= 0) {
            return 'out_of_stock';
        }

        if ($this->isLowStock()) {
            return 'low_stock';
        }

        return 'available';
    }

    /**
     * Get price for specific customer.
     *
     * @param int $priceListId
     * @return float|null
     */
    public function getPriceForList(int $priceListId): ?float
    {
        $priceItem = $this->priceListItems()
            ->where('price_list_id', $priceListId)
            ->first();

        return $priceItem ? $priceItem->price : null;
    }

    /**
     * Get effective price for customer (with fallback to base price).
     *
     * @param int|null $priceListId
     * @return float
     */
    public function getEffectivePrice(?int $priceListId = null): float
    {
        if ($priceListId) {
            $price = $this->getPriceForList($priceListId);
            if ($price !== null) {
                return $price;
            }
        }

        return $this->base_price;
    }
}