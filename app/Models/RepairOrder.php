<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'vehicle_id',
    'received_at',
    'mileage',
    'complaint',
    'diagnosis',
    'recommendations',
    'next_service_date',
    'next_service_mileage',
    'status',
    'labor_total',
    'parts_total',
    'total',
    'completed_at',
    'notes',
])]
class RepairOrder extends Model
{
    public const STATUS_IN_PROGRESS = 'in_progress';

    public const STATUS_READY = 'ready';

    public const STATUS_DELIVERED = 'delivered';

    protected $attributes = [
        'status' => self::STATUS_IN_PROGRESS,
        'labor_total' => 0,
        'parts_total' => 0,
        'total' => 0,
    ];

    protected function casts(): array
    {
        return [
            'received_at' => 'date',
            'next_service_date' => 'date',
            'completed_at' => 'datetime',
            'labor_total' => 'decimal:2',
            'parts_total' => 'decimal:2',
            'total' => 'decimal:2',
        ];
    }

    public function vehicle(): BelongsTo
    {
        return $this->belongsTo(Vehicle::class);
    }

    public function works(): HasMany
    {
        return $this->hasMany(RepairWork::class);
    }

    public function parts(): HasMany
    {
        return $this->hasMany(RepairPart::class);
    }
}
