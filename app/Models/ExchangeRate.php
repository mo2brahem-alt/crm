<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ExchangeRate extends Model
{
    protected $fillable = [
        'rate_date',
        'effective_rate_date',
        'source_currency',
        'target_currency',
        'rate',
        'provider',
        'fetched_at',
    ];

    protected function casts(): array
    {
        return [
            'rate_date' => 'date',
            'effective_rate_date' => 'date',
            'rate' => 'decimal:8',
            'fetched_at' => 'datetime',
        ];
    }
}
