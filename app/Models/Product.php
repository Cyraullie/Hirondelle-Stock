<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

#[Fillable(['team_id', 'article_number', 'designation', 'description'])]
class Product extends Model
{
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    public function cartons(): BelongsToMany
    {
        return $this->belongsToMany(Carton::class, 'carton_products')
            ->withTimestamps();
    }

    public function cartonStocks(): HasMany
    {
        return $this->hasMany(CartonStock::class);
    }
}