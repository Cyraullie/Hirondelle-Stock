<?php

namespace App\Actions\Teams;

use App\Enums\TeamRole;
use App\Models\Team;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use App\Models\Plan;

class CreateTeam
{
    /**
     * Create a new team and add the user as owner.
     */
    public function handle(User $user, string $name, bool $isPersonal = false): Team
    {
        return DB::transaction(function () use ($user, $name, $isPersonal) {
		    $freePlan = Plan::query()
            ->where('slug', 'free')
            ->where('is_active', true)
            ->firstOrFail();
            $team = Team::create([
                'name' => $name,
                'is_personal' => $isPersonal,
                'plan_id' => $freePlan->id,
            ]);

            $membership = $team->memberships()->create([
                'user_id' => $user->id,
                'role' => TeamRole::Owner,
            ]);

            $user->switchTeam($team);

            return $team;
        });
    }
}
