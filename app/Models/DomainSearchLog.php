<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class DomainSearchLog extends Model
{
    protected $fillable = [
        'query',
        'domain_label',
        'primary_tld',
        'tlds_checked',
        'total_checked',
        'available_count',
        'taken_count',
        'error_count',
        'status',
        'error_code',
        'error_message',
        'latency_ms',
        'from_cache',
        'results_snapshot',
        'ip_hash',
    ];

    protected $casts = [
        'tlds_checked' => 'array',
        'results_snapshot' => 'array',
        'total_checked' => 'integer',
        'available_count' => 'integer',
        'taken_count' => 'integer',
        'error_count' => 'integer',
        'latency_ms' => 'integer',
        'from_cache' => 'boolean',
    ];
}
