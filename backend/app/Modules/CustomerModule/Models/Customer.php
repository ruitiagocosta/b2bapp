<?php

namespace App\Modules\CustomerModule\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Modules\AuthModule\Models\User;

/**
 * Customer Model
 *
 * Represents B2B customers with commercial terms.
 */
class Customer extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'customers';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'company_name',
        'tax_id',
        'email',
        'phone',
        'address',
        'city',
        'postal_code',
        'country',
        'price_list_id',
        'credit_limit',
        'payment_terms',
        'active',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'credit_limit' => 'decimal:2',
        'payment_terms' => 'integer',
        'active' => 'boolean',
        'price_list_id' => 'integer',
    ];

    /**
     * Get the users associated with the customer.
     *
     * @return \Illuminate\Database\Eloquent\Relations\HasMany
     */
    public function users()
    {
        return $this->hasMany(User::class);
    }

    /**
     * Scope to only include active customers.
     *
     * @param \Illuminate\Database\Eloquent\Builder $query
     * @return \Illuminate\Database\Eloquent\Builder
     */
    public function scopeActive($query)
    {
        return $query->where('active', true);
    }
}