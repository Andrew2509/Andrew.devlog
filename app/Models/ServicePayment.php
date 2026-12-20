<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ServicePayment extends Model
{
    public const STATUSES = [
        'pending' => 'Menunggu Pembayaran',
        'waiting_verification' => 'Menunggu Verifikasi Admin',
        'paid' => 'Lunas',
        'failed' => 'Gagal',
        'expired' => 'Kedaluwarsa',
        'refunded' => 'Refund',
    ];

    protected $fillable = [
        'service_order_id',
        'payment_reference',
        'gateway',
        'mode',
        'amount',
        'currency',
        'status',
        'payment_url',
        'proof_note',
        'gateway_payload',
        'paid_at',
    ];

    protected $casts = [
        'amount' => 'integer',
        'gateway_payload' => 'array',
        'paid_at' => 'datetime',
    ];

    public function order(): BelongsTo
    {
        return $this->belongsTo(ServiceOrder::class, 'service_order_id');
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    public function getFormattedAmountAttribute(): string
    {
        return 'Rp' . number_format((int) $this->amount, 0, ',', '.');
    }
}
