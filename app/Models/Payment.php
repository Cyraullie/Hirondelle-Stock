<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

#[Fillable([
    'team_id',
    'plan_id',
    'user_id',
    'amount',
    'currency',
    'billing_interval',
    'provider',
    'stripe_checkout_session_id',
    'stripe_payment_intent_id',
    'status',
    'metadata',
    'paid_at',
])]
class Payment extends Model
{
    /**
     * Équipe concernée par le paiement.
     */
    public function team(): BelongsTo
    {
        return $this->belongsTo(Team::class);
    }

    /**
     * Formule achetée.
     */
    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    /**
     * Utilisateur ayant initié le paiement.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Période d'abonnement créée par ce paiement.
     */
    public function subscription(): HasOne
    {
        return $this->hasOne(TeamSubscription::class);
    }

    protected function casts(): array
    {
        return [
            'amount' => 'integer',
            'metadata' => 'array',
            'paid_at' => 'datetime',
        ];
    }
}
