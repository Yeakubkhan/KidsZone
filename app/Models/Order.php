<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Order extends Model
{
    public const STATUSES = ['pending', 'confirmed', 'processing', 'shipped', 'delivered', 'cancelled'];

    protected $fillable = [
        'order_number', 'user_id', 'customer_name', 'phone', 'email', 'address',
        'city', 'area', 'notes', 'subtotal', 'discount', 'delivery_charge', 'total',
        'coupon_id', 'coupon_code', 'payment_method', 'payment_status',
        'transaction_id', 'gateway_payment_id', 'gateway_trx_id',
        'gateway_status', 'paid_at', 'status', 'stock_restored', 'delivered_at',
    ];

    protected function casts(): array
    {
        return [
            'subtotal' => 'decimal:2',
            'discount' => 'decimal:2',
            'delivery_charge' => 'decimal:2',
            'total' => 'decimal:2',
            'stock_restored' => 'boolean',
            'delivered_at' => 'datetime',
            'paid_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function coupon(): BelongsTo
    {
        return $this->belongsTo(Coupon::class);
    }

    public function getStatusLabelAttribute(): string
    {
        return ucfirst($this->status);
    }

    public function getPaymentMethodLabelAttribute(): string
    {
        return match ($this->payment_method) {
            'cod' => 'Cash on Delivery',
            'bkash_gateway' => 'bKash Online Payment',
            'bkash' => 'bKash Manual (Send Money)',
            'nagad' => 'Nagad Manual (Send Money)',
            default => ucfirst((string) $this->payment_method),
        };
    }

    public function isBkashGateway(): bool
    {
        return $this->payment_method === 'bkash_gateway';
    }

    /** Customer can (re)start an online bKash payment for this order. */
    public function canPayWithBkash(): bool
    {
        return $this->payment_status === 'unpaid'
            && ! in_array($this->status, ['cancelled', 'delivered'], true);
    }

    /** Ordered timeline steps (cancelled is terminal and shown separately). */
    public static function timelineSteps(): array
    {
        return ['pending', 'confirmed', 'processing', 'shipped', 'delivered'];
    }
}
