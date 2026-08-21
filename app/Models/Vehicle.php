<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'client_id',
    'license_plate',
    'vin',
    'make',
    'model',
    'year',
    'transmission',
    'mileage',
    'inspection_until',
    'notes',
    'archived_at',
])]
class Vehicle extends Model
{
    public const TRANSMISSIONS = [
        'manual' => 'Механическая',
        'automatic' => 'Автоматическая',
        'robot' => 'Роботизированная',
        'cvt' => 'Вариатор',
        'other' => 'Другая',
    ];

    public function transmissionLabel(): string
    {
        return self::TRANSMISSIONS[$this->transmission] ?? '—';
    }

    protected function casts(): array
    {
        return [
            'inspection_until' => 'date',
            'archived_at' => 'datetime',
        ];
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class);
    }

    public function repairOrders(): HasMany
    {
        return $this->hasMany(RepairOrder::class);
    }
}
