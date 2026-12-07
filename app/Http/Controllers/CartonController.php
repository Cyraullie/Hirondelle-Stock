<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveCartonRequest;
use App\Models\Carton;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use App\Models\Color;
use App\Models\Size;
use App\Models\StockMovement;
use Inertia\Response;

class CartonController extends Controller
{
    public function store(
        SaveCartonRequest $request,
        Product $product
    ): RedirectResponse {
        $product->cartons()->create($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Carton créé avec succès.',
        ]);

        return to_route('products.show', $product);
    }

    public function update(
        SaveCartonRequest $request,
        Product $product,
        Carton $carton
    ): RedirectResponse {
        abort_unless($carton->product_id === $product->id, 404);

        $carton->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Carton modifié avec succès.',
        ]);

        return to_route('products.show', $product);
    }

    public function destroy(
        Product $product,
        Carton $carton
    ): RedirectResponse {
        abort_unless($carton->product_id === $product->id, 404);

        $deleted = DB::transaction(function () use ($carton) {
            $stocks = $carton->stocks()
                ->lockForUpdate()
                ->get();

            $hasStock = $stocks->contains(
                fn ($stock) => $stock->quantity > 0
            );

            $hasHistory = $stocks->contains(
                fn ($stock) => $stock->movements()->exists()
            );

            if ($hasStock || $hasHistory) {
                return false;
            }

            // Supprimer les éventuelles lignes de stock à zéro.
            $carton->stocks()->delete();

            $carton->delete();

            return true;
        });

        if (! $deleted) {
            return back()->withErrors([
                'carton' => 'Ce carton ne peut pas être supprimé car il contient du stock ou possède un historique de mouvements.',
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Carton supprimé avec succès.',
        ]);

        return to_route('products.show', $product);
    }


	public function show(
		Product $product,
		Carton $carton
	): Response {
		abort_unless($carton->product_id === $product->id, 404);

		$carton->load([
			'stocks' => fn ($query) => $query
				->with(['color', 'size'])
				->orderBy('color_id')
				->orderBy('size_id'),
		]);

		$movements = StockMovement::query()
			->whereHas('cartonStock', function ($query) use ($carton) {
				$query->where('carton_id', $carton->id);
			})
			->with([
				'cartonStock.color',
				'cartonStock.size',
				'user:id,name',
			])
			->latest('created_at')
			->latest('id')
			->paginate(20);

		return Inertia::render('cartons/show', [
			'product' => [
				'id' => $product->id,
				'article_number' => $product->article_number,
				'designation' => $product->designation,
			],

			'carton' => [
				'id' => $carton->id,
				'code' => $carton->code,
				'total_quantity' => $carton->stocks->sum('quantity'),

				'stocks' => $carton->stocks->map(fn ($stock) => [
					'id' => $stock->id,
					'color_id' => $stock->color_id,
					'color' => $stock->color->name,
					'size_id' => $stock->size_id,
					'size' => $stock->size->name,
					'quantity' => $stock->quantity,
				]),
			],

			'colors' => Color::query()->orderBy('name')->get(['id', 'name']),
			'sizes' => Size::query()->orderBy('name')->get(['id', 'name']),

			'movements' => $movements->through(fn ($movement) => [
				'id' => $movement->id,
				'type' => $movement->type,
				'quantity_delta' => $movement->quantity_delta,
				'quantity_before' => $movement->quantity_before,
				'quantity_after' => $movement->quantity_after,
				'reason' => $movement->reason,
				'created_at' => $movement->created_at?->toISOString(),
				'color' => $movement->cartonStock->color->name,
				'size' => $movement->cartonStock->size->name,
				'user' => $movement->user?->name,
			]),
		]);
	}

}