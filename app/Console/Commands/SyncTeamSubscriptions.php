<?php

namespace App\Console\Commands;

use App\Models\Plan;
use App\Models\Team;
use App\Models\TeamSubscription;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class SyncTeamSubscriptions extends Command
{
    protected $signature = 'subscriptions:sync';

    protected $description = 'Synchronise les formules des équipes avec leurs périodes d’abonnement';

    public function handle(): int
    {
        $now = now();

        $freePlan = Plan::query()
            ->where('slug', 'free')
            ->first();

        if (! $freePlan) {
            $this->error('La formule Free est introuvable.');

            return self::FAILURE;
        }

        $teamIds = TeamSubscription::query()
            ->where('status', 'active')
            ->where(function ($query) use ($now) {
                $query->where('starts_at', '<=', $now)
                    ->orWhere('ends_at', '<=', $now);
            })
            ->distinct()
            ->pluck('team_id');

        $updated = 0;

        foreach ($teamIds as $teamId) {
            DB::transaction(function () use ($teamId, $now, $freePlan, &$updated) {
                $team = Team::query()
                    ->lockForUpdate()
                    ->find($teamId);

                if (! $team) {
                    return;
                }

                // La formule Atelier est attribuée manuellement :
                // elle ne doit jamais être remplacée automatiquement.
                if ($team->plan()->where('slug', 'atelier')->exists()) {
                    return;
                }

                // Marquer toutes les périodes terminées comme expirées.
                TeamSubscription::query()
                    ->where('team_id', $team->id)
                    ->where('status', 'active')
                    ->where('ends_at', '<=', $now)
                    ->update([
                        'status' => 'expired',
                        'updated_at' => $now,
                    ]);

                // Chercher la période payante actuellement valide.
                $currentSubscription = TeamSubscription::query()
                    ->where('team_id', $team->id)
                    ->where('status', 'active')
                    ->where('starts_at', '<=', $now)
                    ->where('ends_at', '>', $now)
                    ->orderByDesc('starts_at')
                    ->first();

                if ($currentSubscription) {
                    $newPlanId = $currentSubscription->plan_id;
                } else {
                    // Aucun abonnement payant en cours : retour à Free.
                    $newPlanId = $freePlan->id;
                }

                if ($team->plan_id !== $newPlanId) {
                    $team->update([
                        'plan_id' => $newPlanId,
                    ]);

                    $updated++;
                }
            });
        }

        $this->info("Synchronisation terminée. {$updated} équipe(s) mise(s) à jour.");

        return self::SUCCESS;
    }
}
