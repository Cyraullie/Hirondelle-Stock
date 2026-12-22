<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable([
    'name',
    'slug',
    'max_products',
    'max_cartons',
    'max_users',
    'description',
    'is_active',
])]
class Plan extends Model
{
    public function teams(): HasMany
    {
        return $this->hasMany(Team::class);
    }

    protected function casts(): array
    {
        return [
            'max_products' => 'integer',
            'max_cartons' => 'integer',
            'max_users' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function isUnlimited(): bool
    {
        return $this->max_products === null
            && $this->max_cartons === null
            && $this->max_users === null;
    }
}
