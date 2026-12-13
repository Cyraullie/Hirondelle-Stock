<?php

namespace App\Http\Controllers;

use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\TeamInvitation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $teamId = $request->user()->current_team_id;
        $email = strtolower($request->user()->email);

        $pendingInvitations = TeamInvitation::query()
            ->with(['inviter', 'team'])
            ->whereRaw('LOWER(email) = ?', [$email])
            ->whereNull('accepted_at')
            ->where(fn ($query) => $query
                ->whereNull('expires_at')
                ->orWhere('expires_at', '>=', now()))
            ->latest()
            ->get()
            ->map(fn (TeamInvitation $invitation) => [
                'code' => $invitation->code,
                'inviterName' => $invitation->inviter->name,
                'team' => [
                    'name' => $invitation->team->name,
                    'slug' => $invitation->team->slug,
                ],
            ]);

        $recentMovements = StockMovement::query()
            ->whereHas('cartonStock.carton', fn ($query) => $query
                ->where('team_id', $teamId)
            )
            ->with([
                'cartonStock.product',
                'cartonStock.carton',
                'cartonStock.color',
                'cartonStock.size',
                'user',
            ])
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->limit(8)
            ->get()
            ->map(function (StockMovement $movement) {
                $cartonStock = $movement->cartonStock;
                $carton = $cartonStock->carton;
                $product = $cartonStock->product;

                return [
                    'id' => $movement->id,
                    'type' => $movement->type,
                    'quantity_delta' => $movement->quantity_delta,
                    'color' => $cartonStock->color->name,
                    'size' => $cartonStock->size->name,
                    'carton_code' => $carton->code,
                    'product_id' => $product->id,
                    'product_designation' => $product->designation,
                    'created_at' => $movement->created_at?->toIso8601String(),
                    'user' => $movement->user?->name,
                    'carton_id' => $carton->id,
                ];
            });

        return Inertia::render('dashboard', [
            'pendingInvitations' => $pendingInvitations,
            'stats' => [
                'products' => Product::where('team_id', $teamId)->count(),
                'cartons' => Carton::where('team_id', $teamId)->count(),
                'quantity' => (int) CartonStock::whereHas(
                    'carton',
                    fn ($query) => $query->where('team_id', $teamId)
                )->sum('quantity'),
            ],
            'recentMovements' => $recentMovements,
        ]);
    }
}