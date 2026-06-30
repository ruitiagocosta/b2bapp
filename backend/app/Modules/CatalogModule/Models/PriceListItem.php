<?php

namespace App\Modules\CatalogModule\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * Price List Item Model
 *
 * Represents customer-specific pricing for products.
 */
class PriceListItem extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'price_list_items';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'price_list_id',
        'product_id',
        'price',
        'min_quantity',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'price' => 'decimal:2',
        'min_quantity' => 'integer',
    ];

    /**
     * Get the price list that owns the item.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function priceList()
    {
        return $this->belongsTo(PriceList::class);
    }

    /**
     * Get the product for this price item.
     *
     * @return \Illuminate\Database\Eloquent\Relations\BelongsTo
     */
    public function product()
    {
        return $this->belongsTo(Product::class);
    }

    /**
     * Scope to filter by price list.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $priceListId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByPriceList($query, int $priceListId)
    {
        return $query->where('price_list_id', $priceListId);
    }

    /**
     * Scope to filter by product.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $productId
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeByProduct($query, int $productId)
    {
        return $query->where('product_id', $productId);
    }

    /**
     * Scope to filter by minimum quantity.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @param int $quantity
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeForQuantity($query, int $quantity)
    {
        return $query->where('min_quantity', '<=', $quantity);
    }
}