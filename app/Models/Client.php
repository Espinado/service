<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'phone', 'email', 'notes'])]
class Client extends Model
{
    public function vehicles(): HasMany
    {
        return $this->hasMany(Vehicle::class);
    }
}
