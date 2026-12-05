<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'carton_stock_id',
    'user_id',
    'type',
    'quantity_delta',
    'quantity_before',
    'quantity_after',
    'reason',
])]
class StockMovement extends Model
{
    public const TYPE_ENTRY = 'entry';

    public const TYPE_EXIT = 'exit';

    public const TYPE_ADJUSTMENT = 'adjustment';

    // Les mouvements sont historiques : ils ne sont pas modifiés.
    // created_at est renseigné automatiquement par MySQL.
    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'quantity_delta' => 'integer',
            'quantity_before' => 'integer',
            'quantity_after' => 'integer',
            'created_at' => 'datetime',
        ];
    }

    public function cartonStock(): BelongsTo
    {
        return $this->belongsTo(CartonStock::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
