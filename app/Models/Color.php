<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name'])]
class Color extends Model
{
    public function cartonStocks(): HasMany
    {
        return $this->hasMany(CartonStock::class);
    }
}
