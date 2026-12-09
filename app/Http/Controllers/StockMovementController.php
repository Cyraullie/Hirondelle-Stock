<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveStockMovementRequest;
use App\Models\Carton;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;

class StockMovementController extends Controller
{
    public function store(
        SaveStockMovementRequest $request,
        Product $product,
        Carton $carton,
        StockMovementService $service
    ): RedirectResponse {
        $teamId = $request->user()->current_team_id;

        abort_unless(
            $product->team_id === $teamId
            && $carton->team_id === $teamId
            && $carton->product_id === $product->id,
            404
        );

        $service->record(
            $carton,
            $request->validated(),
            $request->user()->id
        );

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $request->input('type') === StockMovement::TYPE_ENTRY
                ? 'Entrée de stock enregistrée.'
                : 'Sortie de stock enregistrée.',
        ]);

        return to_route('products.cartons.show', [$product, $carton]);
    }
}
