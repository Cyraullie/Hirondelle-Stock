<?php

namespace App\Services;

use App\Models\Carton;
use App\Models\Product;
use App\Models\Team;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PlanLimitService
{
    public function ensureCanCreateProduct(Team $team): void
    {
        $count = Product::where('team_id', $team->id)->count();

        $this->ensureWithinLimit(
            $team,
            'max_products',
            $count,
            'Vous avez atteint la limite de produits de votre formule.'
        );
    }

    public function ensureCanCreateCarton(Team $team): void
    {
        $count = Carton::where('team_id', $team->id)->count();

        $this->ensureWithinLimit(
            $team,
            'max_cartons',
            $count,
            'Vous avez atteint la limite de cartons de votre formule.'
        );
    }

    public function ensureCanAddUser(Team $team): void
    {
        // Membres déjà présents dans l'entreprise.
        $membersCount = DB::table('team_members')
            ->where('team_id', $team->id)
            ->count();

        // Invitations encore en attente et non expirées.
        $invitationsCount = DB::table('team_invitations')
            ->where('team_id', $team->id)
            ->whereNull('accepted_at')
            ->where(function ($query) {
                $query->whereNull('expires_at')
                    ->orWhere('expires_at', '>', now());
            })
            ->count();

        $this->ensureWithinLimit(
            $team,
            'max_users',
            $membersCount + $invitationsCount,
            'Vous avez atteint la limite d’utilisateurs de votre formule.'
        );
    }

    private function ensureWithinLimit(
        Team $team,
        string $limitColumn,
        int $currentCount,
        string $message
    ): void {
        $team->loadMissing('plan');

        if (! $team->plan) {
            throw ValidationException::withMessages([
                'plan' => 'Aucune formule n’est associée à cette entreprise.',
            ]);
        }
        
        if (! $team->plan->is_active) {
            throw ValidationException::withMessages([
                'plan' => 'Votre formule est inactive. Veuillez contacter l’administration.',
            ]);
        }
        
        $limit = $team->plan->{$limitColumn};

        // Une limite à null signifie illimité.
        if ($limit === null) {
            return;
        }

        if ($currentCount >= $limit) {
            throw ValidationException::withMessages([
                'quota' => $message,
            ]);
        }
    }
}
