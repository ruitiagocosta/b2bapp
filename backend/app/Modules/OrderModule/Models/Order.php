<?php

namespace App\Modules\OrderModule\Models;

use App\Modules\CustomerModule\Models\Customer;
use App\Modules\AuthModule\Models\User;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Order Model
 *
 * Represents customer orders with status workflow management.
 */
class Order extends Model
{
    use HasFactory;

    /**
     * The table associated with the model.
     *
     * @var string
     */
    protected $table = 'orders';

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'customer_id',
        'user_id',
        'order_number',
        'status',
        'total_amount',
        'notes',
        'submitted_at',
        'approved_at',
        'shipped_at',
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array<string, string>
     */
    protected $casts = [
        'customer_id' => 'integer',
        'user_id' => 'integer',
        'total_amount' => 'decimal:2',
        'submitted_at' => 'datetime',
        'approved_at' => 'datetime',
        'shipped_at' => 'datetime',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'updated_at',
    ];

    /**
     * Get the customer that owns the order.
     *
     * @return BelongsTo
     */
    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    /**
     * Get the user who created the order.
     *
     * @return BelongsTo
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Get the items for the order.
     *
     * @return HasMany
     */
    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /**
     * Get the status history for the order.
     *
     * @return HasMany
     */
    public function statusHistory(): HasMany
    {
        return $this->hasMany(OrderStatusHistory::class)->orderByDesc('created_at')->orderByDesc('id');
    }

    /**
     * Scope to filter by status.
     *
     * @param $query
     * @param string $status
     * @return mixed
     */
    public function scopeByStatus($query, string $status)
    {
        return $query->where('status', $status);
    }

    /**
     * Scope to get orders for specific customer.
     *
     * @param $query
     * @param int $customerId
     * @return mixed
     */
    public function scopeByCustomer($query, int $customerId)
    {
        return $query->where('customer_id', $customerId);
    }

    /**
     * Scope to get recent orders.
     *
     * @param $query
     * @return mixed
     */
    public function scopeRecent($query)
    {
        return $query->orderBy('created_at', 'desc');
    }

    /**
     * Check if order can transition to given status.
     *
     * @param string $newStatus
     * @return bool
     */
    public function canTransitionTo(string $newStatus): bool
    {
        $validTransitions = $this->getValidTransitions();

        return in_array($newStatus, $validTransitions[$this->status] ?? []);
    }

    /**
     * Get valid status transitions.
     *
     * @return array
     */
    public function getValidTransitions(): array
    {
        return [
            'draft' => ['submitted', 'cancelled'],
            'submitted' => ['approved', 'rejected', 'cancelled'],
            'approved' => ['processing', 'cancelled'],
            'processing' => ['shipped', 'cancelled'],
            'shipped' => [], // Final state
            'cancelled' => [], // Final state
            'rejected' => [], // Final state
        ];
    }

    /**
     * Get final states.
     *
     * @return array
     */
    public function getFinalStates(): array
    {
        return ['shipped', 'cancelled', 'rejected'];
    }

    /**
     * Check if order is in final state.
     *
     * @return bool
     */
    public function isFinal(): bool
    {
        return in_array($this->status, $this->getFinalStates());
    }

    /**
     * Check if order is editable.
     *
     * @return bool
     */
    public function isEditable(): bool
    {
        return $this->status === 'draft';
    }

    /**
     * Check if order can be cancelled.
     *
     * @return bool
     */
    public function canBeCancelled(): bool
    {
        return !$this->isFinal() && $this->status !== 'cancelled';
    }

    /**
     * Generate unique order number.
     *
     * @return string
     */
    public static function generateOrderNumber(): string
    {
        $year = now()->format('Y');
        $sequence = static::whereYear('created_at', now()->year)->count() + 1;

        return sprintf('ORD-%s-%05d', $year, $sequence);
    }

    /**
     * Scope to filter by year.
     *
     * @param $query
     * @param int $year
     * @return mixed
     */
    public function scopeByYear($query, int $year)
    {
        return $query->whereYear('created_at', $year);
    }

    /**
     * Scope to filter by date range.
     *
     * @param $query
     * @param string $from
     * @param string $to
     * @return mixed
     */
    public function scopeDateRange($query, string $from, string $to)
    {
        return $query->whereBetween('created_at', [$from, $to]);
    }

    /**
     * Calculate total from items.
     *
     * @return float
     */
    public function calculateTotal(): float
    {
        return (float) $this->items()->sum('subtotal');
    }

    /**
     * Update order total from items.
     *
     * @return bool
     */
    public function updateTotal(): bool
    {
        $this->total_amount = $this->calculateTotal();
        return $this->save();
    }

    /**
     * Get order display status.
     *
     * @return string
     */
    public function getDisplayStatus(): string
    {
        return match($this->status) {
            'draft' => 'Rascunho',
            'submitted' => 'Submetido',
            'approved' => 'Aprovado',
            'processing' => 'Em Preparação',
            'shipped' => 'Expedido',
            'cancelled' => 'Cancelado',
            'rejected' => 'Rejeitado',
            default => 'Unknown',
        };
    }

    /**
     * Get order status color.
     *
     * @return string
     */
    public function getStatusColor(): string
    {
        return match($this->status) {
            'draft' => 'gray',
            'submitted' => 'blue',
            'approved' => 'green',
            'processing' => 'yellow',
            'shipped' => 'green',
            'cancelled' => 'red',
            'rejected' => 'red',
            default => 'gray',
        };
    }
}
