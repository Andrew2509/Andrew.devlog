<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class ServiceOrder extends Model
{
    use SoftDeletes;

    public const STATUSES = [
        'pending_payment' => 'Menunggu Pembayaran',
        'paid' => 'Pembayaran Terkonfirmasi',
        'in_progress' => 'Sedang Dikerjakan',
        'completed' => 'Selesai',
        'cancelled' => 'Dibatalkan',
    ];

    public const PAYMENT_METHODS = [
        'manual_transfer' => 'Transfer Bank / QRIS Resmi Andrew.DevLog',
        'midtrans' => 'Payment Gateway (Midtrans)',
        'xendit' => 'Payment Gateway (Xendit)',
    ];

    protected $fillable = [
        'order_code',
        'user_id',
        'digital_service_id',
        'customer_name',
        'customer_email',
        'customer_phone',
        'domain_name',
        'hosting_provider',
        'project_notes',
        'subtotal',
        'discount',
        'total_amount',
        'currency',
        'status',
        'payment_method',
        'tracking_token',
    ];

    protected $casts = [
        'subtotal' => 'integer',
        'discount' => 'integer',
        'total_amount' => 'integer',
    ];

    public function service(): BelongsTo
    {
        return $this->belongsTo(DigitalService::class, 'digital_service_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(ServicePayment::class, 'service_order_id');
    }

    public function latestPayment(): HasOne
    {
        return $this->hasOne(ServicePayment::class, 'service_order_id')->latestOfMany();
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getFormattedTotalAttribute(): string
    {
        return 'Rp' . number_format((int) $this->total_amount, 0, ',', '.');
    }
}
