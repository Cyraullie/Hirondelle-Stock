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
            && $carton->team_id === $teamId,
            404
        );

        $selectedProduct = Product::query()
            ->where('team_id', $teamId)
            ->findOrFail($request->validated('product_id'));

        $service->record(
            $selectedProduct,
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
    
    public function storeStandalone(
        SaveStockMovementRequest $request,
        Carton $carton,
        StockMovementService $service
    ): RedirectResponse {
        abort_unless(
            $carton->team_id === $request->user()->current_team_id,
            404
        );
    
        $selectedProduct = Product::query()
            ->where('team_id', $carton->team_id)
            ->findOrFail($request->validated('product_id'));
    
        $service->record(
            $selectedProduct,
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
    
        return to_route('cartons.show', $carton);
    }
    

}
