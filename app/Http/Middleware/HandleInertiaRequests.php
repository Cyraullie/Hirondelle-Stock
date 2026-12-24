<?php

namespace App\Http\Middleware;

use Illuminate\Http\Request;
use Inertia\Middleware;
use App\Models\Carton;
use App\Models\Product;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that's loaded on the first page visit.
     *
     * @see https://inertiajs.com/server-side-setup#root-template
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determines the current asset version.
     *
     * @see https://inertiajs.com/asset-versioning
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @see https://inertiajs.com/shared-data
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();

        return [
            ...parent::share($request),
            'name' => config('app.name'),
			'auth' => [
				'user' => $user ? [
					...$user->only([
						'id',
						'name',
						'email',
						'email_verified_at',
						'created_at',
						'updated_at',
					]),
					'is_admin' => $user->isAdmin(),
				] : null,
			],
            'sidebarOpen' => ! $request->hasCookie('sidebar_state') || $request->cookie('sidebar_state') === 'true',
            'currentTeam' => fn () => $user?->currentTeam ? $user->toUserTeam($user->currentTeam) : null,
            	'planUsage' => function () use ($user) {
                    $team = $user?->currentTeam;
                
                    if (! $team) {
                        return null;
                    }
                
                    $team->loadMissing('plan');
                
                    if (! $team->plan) {
                        return null;
                    }
                
                    $pendingInvitationsCount = $team->invitations()
                        ->whereNull('accepted_at')
                        ->where(function ($query) {
                            $query->whereNull('expires_at')
                                ->orWhere('expires_at', '>', now());
                        })
                        ->count();
                
                    return [
                        'plan' => [
                            'name' => $team->plan->name,
                            'slug' => $team->plan->slug,
                            'is_active' => $team->plan->is_active,
                        ],
                        'limits' => [
                            'products' => $team->plan->max_products,
                            'cartons' => $team->plan->max_cartons,
                            'users' => $team->plan->max_users,
                        ],
                        'usage' => [
                            'products' => Product::where('team_id', $team->id)->count(),
                            'cartons' => Carton::where('team_id', $team->id)->count(),
                            'users' => $team->memberships()->count() + $pendingInvitationsCount,
                        ],
                    ];
                },
            'teams' => fn () => $user?->toUserTeams(includeCurrent: true) ?? [],
        ];
    }
}
