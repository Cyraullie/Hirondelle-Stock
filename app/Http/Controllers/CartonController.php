<?php

namespace App\Http\Controllers;


use App\Http\Requests\SaveCartonRequest;
use App\Models\Carton;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\StockMovement;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;
use App\Models\Team;
use App\Services\PlanLimitService;

class CartonController extends Controller
{
    public function store(
        SaveCartonRequest $request,
        Product $product,
        PlanLimitService $planLimits
    ): RedirectResponse {
        $this->ensureProductBelongsToCurrentTeam($product);
    
        $team = Team::findOrFail($product->team_id);
    
        $planLimits->ensureCanCreateCarton($team);
    
        $carton = Carton::create([
            ...$request->validated(),
            'team_id' => $team->id,
        ]);
    
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Carton créé avec succès.',
        ]);
    
        return to_route('products.cartons.show', [$product, $carton]);
    }

    public function update(
        SaveCartonRequest $request,
        Product $product,
        Carton $carton
    ): RedirectResponse {
        $this->ensureCartonBelongsToCurrentTeam($product, $carton);

        $carton->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Carton modifié avec succès.',
        ]);

        return to_route('products.cartons.show', [$product, $carton]);
    }

    public function destroy(
        Product $product,
        Carton $carton
    ): RedirectResponse {
        $this->ensureCartonBelongsToCurrentTeam($product, $carton);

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

            $carton->products()->detach();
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
        $this->ensureCartonBelongsToCurrentTeam($product, $carton);
        $associatedProducts = $carton->products()
            ->orderBy('article_number')
            ->get(['products.id', 'products.article_number', 'products.designation']);

        $availableProducts = Product::query()
            ->where('team_id', $carton->team_id)
            ->whereDoesntHave('cartons', fn ($query) => $query
                ->where('cartons.id', $carton->id)
            )
            ->orderBy('article_number')
            ->get(['id', 'article_number', 'designation']);
        $carton->load([
            'stocks' => fn ($query) => $query
                ->with(['product', 'color', 'size'])
                ->orderBy('product_id')
                ->orderBy('color_id')
                ->orderBy('size_id'),
        ]);

        $movements = StockMovement::query()
            ->whereHas('cartonStock', fn ($query) => $query
                ->where('carton_id', $carton->id)
            )
            ->with([
                'cartonStock.product',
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
            'associatedProducts' => $associatedProducts,
            'availableProducts' => $availableProducts,

            'carton' => [
                'id' => $carton->id,
                'code' => $carton->code,
                'total_quantity' => $carton->stocks->sum('quantity'),

                'stocks' => $carton->stocks->map(fn ($stock) => [
                    'id' => $stock->id,
                    'product_id' => $stock->product_id,
                    'product_article_number' => $stock->product->article_number,
                    'product_designation' => $stock->product->designation,
                    'color_id' => $stock->color_id,
                    'color' => $stock->color->name,
                    'size_id' => $stock->size_id,
                    'size' => $stock->size->name,
                    'quantity' => $stock->quantity,
                ]),
            ],

            'products' => Product::query()
                ->where('team_id', $carton->team_id)
                ->orderBy('article_number')
                ->get(['id', 'article_number', 'designation']),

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
                'product' => $movement->cartonStock->product->designation,
                'color' => $movement->cartonStock->color->name,
                'size' => $movement->cartonStock->size->name,
                'user' => $movement->user?->name,
            ]),
        ]);
    }

    private function ensureProductBelongsToCurrentTeam(Product $product): void
    {
        abort_unless(
            $product->team_id === auth()->user()->current_team_id,
            404
        );
    }

    private function ensureCartonBelongsToCurrentTeam(
        Product $product,
        Carton $carton
    ): void {
        $this->ensureProductBelongsToCurrentTeam($product);

        abort_unless(
            $carton->team_id === $product->team_id,
            404
        );
    }

    public function attachProduct(
        Request $request,
        Product $product,
        Carton $carton
    ): RedirectResponse {
        $this->ensureCartonBelongsToCurrentTeam($product, $carton);

        $data = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('team_id', $carton->team_id),
            ],
        ]);

        $carton->products()->syncWithoutDetaching([
            $data['product_id'],
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Produit associé au carton.',
        ]);

        return back();
    }

    public function detachProduct(
        Product $product,
        Carton $carton,
        Product $associatedProduct
    ): RedirectResponse {
        $this->ensureCartonBelongsToCurrentTeam($product, $carton);

        abort_unless(
            $associatedProduct->team_id === $carton->team_id,
            404
        );

        $detached = DB::transaction(function () use ($carton, $associatedProduct) {
            $lockedCarton = Carton::query()
                ->where('team_id', $carton->team_id)
                ->lockForUpdate()
                ->findOrFail($carton->id);

            $stocks = $lockedCarton->stocks()
                ->where('product_id', $associatedProduct->id)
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

            $stocks->each->delete();

            $lockedCarton->products()->detach($associatedProduct->id);

            return true;
        });

        if (! $detached) {
            return back()->withErrors([
                'association' => 'Impossible de retirer ce produit : il possède encore du stock ou un historique de mouvements dans ce carton.',
            ]);
        }

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Association supprimée.',
        ]);

        return back();
    }

	public function index(): Response
    {
        $teamId = auth()->user()->current_team_id;
    
        $cartons = Carton::query()
            ->where('team_id', $teamId)
            ->with([
                'stocks.product:id,article_number,designation',
                'stocks.color:id,name',
                'stocks.size:id,name',
            ])
            ->withSum('stocks', 'quantity')
            ->withCount('products')
            ->orderBy('code')
            ->get()
            ->map(fn ($carton) => [
                'id' => $carton->id,
                'code' => $carton->code,
                'total_quantity' => (int) $carton->stocks_sum_quantity,
                'products_count' => $carton->products_count,
                'products' => $carton->stocks
                    ->groupBy('product_id')
                    ->map(fn ($stocks) => [
                        'id' => $stocks->first()->product->id,
                        'article_number' => $stocks->first()->product->article_number,
                        'designation' => $stocks->first()->product->designation,
                        'quantity' => $stocks->sum('quantity'),
                    ])
                    ->values(),
            ]);
    
        return Inertia::render('cartons/index', [
            'cartons' => $cartons,
        ]);
    }
	

	public function storeStandalone(
        SaveCartonRequest $request,
        PlanLimitService $planLimits
    ): RedirectResponse {
        $team = Team::findOrFail($request->user()->current_team_id);
    
        $planLimits->ensureCanCreateCarton($team);
    
        $carton = Carton::create([
            ...$request->validated(),
            'team_id' => $team->id,
        ]);
    
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Carton créé avec succès.',
        ]);
    
        return to_route('cartons.index');
    }
    
    public function showStandalone(Carton $carton): Response
    {
        abort_unless(
            $carton->team_id === auth()->user()->current_team_id,
            404
        );
    
        $associatedProducts = $carton->products()
            ->orderBy('article_number')
            ->get(['products.id', 'products.article_number', 'products.designation']);
    
        $availableProducts = Product::query()
            ->where('team_id', $carton->team_id)
            ->whereDoesntHave('cartons', fn ($query) => $query
                ->where('cartons.id', $carton->id)
            )
            ->orderBy('article_number')
            ->get(['id', 'article_number', 'designation']);
    
        $carton->load([
            'stocks' => fn ($query) => $query
                ->with(['product', 'color', 'size'])
                ->orderBy('product_id')
                ->orderBy('color_id')
                ->orderBy('size_id'),
        ]);
    
        $movements = StockMovement::query()
            ->whereHas('cartonStock', fn ($query) => $query
                ->where('carton_id', $carton->id)
            )
            ->with([
                'cartonStock.product',
                'cartonStock.color',
                'cartonStock.size',
                'user:id,name',
            ])
            ->latest('created_at')
            ->latest('id')
            ->paginate(20);
    
        return Inertia::render('cartons/show', [
            'product' => null,
            'associatedProducts' => $associatedProducts,
            'availableProducts' => $availableProducts,
            'carton' => [
                'id' => $carton->id,
                'code' => $carton->code,
                'total_quantity' => $carton->stocks->sum('quantity'),
                'stocks' => $carton->stocks->map(fn ($stock) => [
                    'id' => $stock->id,
                    'product_id' => $stock->product_id,
                    'product_article_number' => $stock->product->article_number,
                    'product_designation' => $stock->product->designation,
                    'color_id' => $stock->color_id,
                    'color' => $stock->color->name,
                    'size_id' => $stock->size_id,
                    'size' => $stock->size->name,
                    'quantity' => $stock->quantity,
                ]),
            ],
            'products' => Product::query()
                ->where('team_id', $carton->team_id)
                ->orderBy('article_number')
                ->get(['id', 'article_number', 'designation']),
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
                'product' => $movement->cartonStock->product->designation,
                'color' => $movement->cartonStock->color->name,
                'size' => $movement->cartonStock->size->name,
                'user' => $movement->user?->name,
            ]),
        ]);
    }
    
    public function updateStandalone(
        SaveCartonRequest $request,
        Carton $carton
    ): RedirectResponse {
        abort_unless(
            $carton->team_id === $request->user()->current_team_id,
            404
        );
    
        $carton->update($request->validated());
    
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Carton modifié avec succès.',
        ]);
    
        return to_route('cartons.show', $carton);
    }
    
    public function destroyStandalone(Carton $carton): RedirectResponse
    {
        abort_unless(
            $carton->team_id === auth()->user()->current_team_id,
            404
        );
    
        $deleted = DB::transaction(function () use ($carton) {
            $stocks = $carton->stocks()->lockForUpdate()->get();
    
            $hasStock = $stocks->contains(
                fn ($stock) => $stock->quantity > 0
            );
    
            $hasHistory = $stocks->contains(
                fn ($stock) => $stock->movements()->exists()
            );
    
            if ($hasStock || $hasHistory) {
                return false;
            }
    
            $carton->products()->detach();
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
    
        return to_route('cartons.index');
    }
    
    public function attachProductStandalone(
        Request $request,
        Carton $carton
    ): RedirectResponse {
        abort_unless(
            $carton->team_id === $request->user()->current_team_id,
            404
        );
    
        $data = $request->validate([
            'product_id' => [
                'required',
                'integer',
                Rule::exists('products', 'id')
                    ->where('team_id', $carton->team_id),
            ],
        ]);
    
        $carton->products()->syncWithoutDetaching([
            $data['product_id'],
        ]);
    
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Produit associé au carton.',
        ]);
    
        return back();
    }
    
    public function detachProductStandalone(
        Carton $carton,
        Product $associatedProduct
    ): RedirectResponse {
        abort_unless(
            $carton->team_id === auth()->user()->current_team_id
            && $associatedProduct->team_id === $carton->team_id,
            404
        );
    
        $detached = DB::transaction(function () use ($carton, $associatedProduct) {
            $lockedCarton = Carton::query()
                ->where('team_id', $carton->team_id)
                ->lockForUpdate()
                ->findOrFail($carton->id);
    
            $stocks = $lockedCarton->stocks()
                ->where('product_id', $associatedProduct->id)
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
    
            $stocks->each->delete();
            $lockedCarton->products()->detach($associatedProduct->id);
    
            return true;
        });
    
        if (! $detached) {
            return back()->withErrors([
                'association' => 'Impossible de retirer ce produit : il possède encore du stock ou un historique de mouvements dans ce carton.',
            ]);
        }
    
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Association supprimée.',
        ]);
    
        return back();
    }

}