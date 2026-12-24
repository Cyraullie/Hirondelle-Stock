<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Plan;
use App\Models\Team;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

class TeamSubscriptionController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/teams/index', [
            'adminTeams' => Team::query()
                ->with('plan')
                ->withCount('memberships')
                ->orderBy('name')
                ->paginate(20),

            'plans' => Plan::query()
                ->where('is_active', true)
                ->orderBy('monthly_price_cents')
                ->get([
                    'id',
                    'name',
                    'slug',
                    'max_products',
                    'max_cartons',
                    'max_users',
                    'monthly_price_cents',
                    'yearly_price_cents',
                    'is_public',
                ]),
        ]);
    }

    public function updatePlan(Request $request, Team $team): RedirectResponse
    {
        $validated = $request->validate([
            'plan_id' => [
                'required',
                'integer',
                Rule::exists('plans', 'id')
                    ->where('is_active', true),
            ],
        ]);

        DB::transaction(function () use ($team, $validated) {
            $lockedTeam = Team::query()
                ->lockForUpdate()
                ->findOrFail($team->id);

            $lockedTeam->update([
                'plan_id' => $validated['plan_id'],
            ]);
        });

        return to_route('admin.teams.index')
            ->with('success', 'La formule de l’équipe a été modifiée.');
    }
}
