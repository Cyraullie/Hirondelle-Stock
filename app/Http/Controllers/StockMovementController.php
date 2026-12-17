<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveStockMovementRequest;
use App\Models\Carton;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\StockMovementService;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Size;
use Inertia\Response;
use Illuminate\Validation\Rule;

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
    
    public function create(Product $product): Response
    {
        $teamId = auth()->user()->current_team_id;
    
        abort_unless($product->team_id === $teamId, 404);
    
        $cartons = Carton::query()
            ->where('team_id', $teamId)
            ->orderBy('code')
            ->get(['id', 'code']);
    
        $stocks = CartonStock::query()
            ->with([
                'carton:id,code',
                'color:id,name',
                'size:id,name',
            ])
            ->where('product_id', $product->id)
            ->where('quantity', '>', 0)
            ->whereHas('carton', fn ($query) =>
                $query->where('team_id', $teamId)
            )
            ->orderBy('carton_id')
            ->orderBy('color_id')
            ->orderBy('size_id')
            ->get()
            ->map(fn ($stock) => [
                'id' => $stock->id,
                'carton_id' => $stock->carton_id,
                'carton_code' => $stock->carton->code,
                'color_id' => $stock->color_id,
                'color' => $stock->color->name,
                'size_id' => $stock->size_id,
                'size' => $stock->size->name,
                'quantity' => $stock->quantity,
            ]);
    
        return Inertia::render('products/stock-movement', [
            'product' => [
                'id' => $product->id,
                'article_number' => $product->article_number,
                'designation' => $product->designation,
                'barcode' => $product->barcode,
                'total_quantity' => $stocks->sum('quantity'),
            ],
            'cartons' => $cartons,
            'stocks' => $stocks,
            'colors' => Color::query()->orderBy('name')->get(['id', 'name']),
            'sizes' => Size::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }
	
	public function storeFromMovementPage(
        SaveStockMovementRequest $request,
        Product $product,
        StockMovementService $service
    ): RedirectResponse {
        $teamId = $request->user()->current_team_id;
    
        abort_unless($product->team_id === $teamId, 404);
    
        $data = $request->validated();
    
        $cartonId = $request->validate([
            'carton_id' => [
                'required',
                'integer',
                Rule::exists('cartons', 'id')->where('team_id', $teamId),
            ],
        ])['carton_id'];
    
        $carton = Carton::query()
            ->where('team_id', $teamId)
            ->findOrFail($cartonId);
    
        abort_unless((int) $data['product_id'] === $product->id, 404);
    
        $service->record(
            $product,
            $carton,
            $data,
            $request->user()->id
        );
    
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => $data['type'] === StockMovement::TYPE_ENTRY
                ? 'Entrée de stock enregistrée.'
                : 'Sortie de stock enregistrée.',
        ]);
    
        return to_route('products.stock-movement', $product);
    }
}
