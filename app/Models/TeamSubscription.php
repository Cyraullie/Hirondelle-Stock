<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'team_id',
    'plan_id',
    'payment_id',
    'billing_interval',
    'starts_at',
    'ends_at',
    'status',
])]
class TeamSubscription extends Model
{
    /**
     * Équipe bénéficiant de cette période.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Formule souscrite.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Paiement ayant créé cette période.
     */
    public function payment(): BelongsTo
    {
        return $this->belongsTo(Payment::class);
    }

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
        ];
    }

    /**
     * Indique si la période est actuellement valide.
     */
    public function isActive(): bool
    {
        return $this->status === 'active'
            && $this->starts_at->isPast()
            && $this->ends_at->isFuture();
    }

    /**
     * Indique si la période est arrivée à expiration.
     */
    public function isExpired(): bool
    {
        return $this->ends_at->isPast();
    }
}
