<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AnalyticsSnapshot extends Model
{
    use HasFactory;

    protected $fillable = [
        'metric_key',
        'dimension',
        'metric_value',
        'recorded_at',
    ];

    protected function casts(): array
    {
        return [
            'dimension' => 'array',
            'metric_value' => 'decimal:2',
            'recorded_at' => 'datetime',
        ];
    }
}
