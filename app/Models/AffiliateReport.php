<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AffiliateReport extends Model
{
    protected $fillable = [
        'report_period',
        'campaign_code',
        'source',
        'clicks_reported',
        'conversions_count',
        'estimated_commission',
        'approved_commission',
        'currency',
        'status',
        'notes',
        'imported_at',
    ];

    protected $casts = [
        'clicks_reported' => 'integer',
        'conversions_count' => 'integer',
        'estimated_commission' => 'decimal:2',
        'approved_commission' => 'decimal:2',
        'imported_at' => 'datetime',
    ];
}
