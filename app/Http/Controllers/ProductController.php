<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProductRequest;
use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Validation\Rule;
use App\Models\Team;
use App\Services\PlanLimitService;

class ProductController extends Controller
{
    public function index(Request $request): Response
    {
        $teamId = $request->user()->current_team_id;
        $search = $request->string('search')->trim()->toString();

        $products = Product::query()
            ->where('team_id', $teamId)
            ->select('products.*')
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('article_number', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%");
                });
            })
            ->selectSub(
                Carton::query()
                    ->join('carton_products', 'cartons.id', '=', 'carton_products.carton_id')
                    ->selectRaw('COUNT(DISTINCT cartons.id)')
                    ->whereColumn('carton_products.product_id', 'products.id')
                    ->where('cartons.team_id', $teamId),
                'cartons_count'
            )
            ->selectSub(
                CartonStock::query()
                    ->join('cartons', 'carton_stocks.carton_id', '=', 'cartons.id')
                    ->selectRaw('COALESCE(SUM(carton_stocks.quantity), 0)')
                    ->whereColumn('carton_stocks.product_id', 'products.id')
                    ->where('cartons.team_id', $teamId),
                'total_quantity'
            )
            ->orderBy('designation')
            ->paginate(15)
            ->withQueryString();

        return Inertia::render('products/index', [
            'products' => $products,
            'filters' => [
                'search' => $search,
            ],
        ]);
    }

    public function create(): Response
    {
        return Inertia::render('products/create');
    }

    public function store(
        SaveProductRequest $request,
        PlanLimitService $planLimits
    ): RedirectResponse {
        $team = Team::findOrFail($request->user()->current_team_id);
    
        $planLimits->ensureCanCreateProduct($team);
    
        $product = Product::create([
            ...$request->validated(),
            'team_id' => $team->id,
        ]);
    
        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Produit créé avec succès.',
        ]);
    
        return to_route('products.show', $product);
    }

    public function show(Product $product): Response
    {
        $this->ensureProductBelongsToCurrentTeam($product);

        $teamId = auth()->user()->current_team_id;

        $cartons = $product->cartons()
            ->where('cartons.team_id', $teamId)
            ->withSum([
                'stocks' => fn ($query) => $query
                    ->where('product_id', $product->id),
            ], 'quantity')
            ->orderBy('code')
            ->get();

        $availableCartons = Carton::query()
            ->where('team_id', $teamId)
            ->whereDoesntHave('products', fn ($query) => $query
                ->where('products.id', $product->id)
            )
            ->orderBy('code')
            ->get(['id', 'code']);

        $stockByVariant = CartonStock::query()
            ->where('product_id', $product->id)
            ->whereHas('carton', fn ($query) => $query
                ->where('team_id', $teamId)
            )
            ->join('colors', 'carton_stocks.color_id', '=', 'colors.id')
            ->join('sizes', 'carton_stocks.size_id', '=', 'sizes.id')
            ->select([
                'carton_stocks.color_id',
                'carton_stocks.size_id',
                'colors.name as color',
                'sizes.name as size',
            ])
            ->selectRaw('SUM(carton_stocks.quantity) as quantity')
            ->groupBy(
                'carton_stocks.color_id',
                'carton_stocks.size_id',
                'colors.name',
                'sizes.name'
            )
            ->orderBy('colors.name')
            ->orderBy('sizes.name')
            ->get();

        $movementCartons = Carton::query()
            ->where('team_id', $teamId)
            ->orderBy('code')
            ->get(['id', 'code']);

        $availableStocks = CartonStock::query()
            ->with([
                'carton:id,code',
                'color:id,name',
                'size:id,name',
            ])
            ->where('product_id', $product->id)
            ->where('quantity', '>', 0)
            ->whereHas('carton', fn ($query) => $query
                ->where('team_id', $teamId)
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

        $colors = \App\Models\Color::query()
            ->orderBy('name')
            ->get(['id', 'name']);

        $sizes = \App\Models\Size::query()
            ->orderBy('name')
            ->get(['id', 'name']);


        return Inertia::render('products/show', [
            'product' => [
                'id' => $product->id,
                'article_number' => $product->article_number,
                'designation' => $product->designation,
				'barcode' => $product->barcode,
                'description' => $product->description,
                'total_quantity' => $stockByVariant->sum('quantity'),
                'cartons' => $cartons->map(fn ($carton) => [
                    'id' => $carton->id,
                    'code' => $carton->code,
                    'quantity' => (int) ($carton->stocks_sum_quantity ?? 0),
                ]),
                'variants' => $stockByVariant->map(fn ($variant) => [
                    'color' => $variant->color,
                    'size' => $variant->size,
                    'quantity' => (int) $variant->quantity,
                ]),
            ],
            'availableCartons' => $availableCartons,
            'movementCartons' => $movementCartons,
            'availableStocks' => $availableStocks,
            'colors' => $colors,
            'sizes' => $sizes,

        ]);
    }

    public function edit(Product $product): Response
    {
        $this->ensureProductBelongsToCurrentTeam($product);

        return Inertia::render('products/edit', [
            'product' => [
                'id' => $product->id,
                'article_number' => $product->article_number,
                'designation' => $product->designation,
                'description' => $product->description,
            ],
        ]);
    }

    public function update(
        SaveProductRequest $request,
        Product $product
    ): RedirectResponse {
        $this->ensureProductBelongsToCurrentTeam($product);

        $product->update($request->validated());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Produit modifié avec succès.',
        ]);

        return to_route('products.show', $product);
    }

    public function destroy(Product $product): RedirectResponse
    {
        $this->ensureProductBelongsToCurrentTeam($product);

        if (
            $product->cartonStocks()->exists()
            || $product->cartons()->exists()
        ) {
            return back()->withErrors([
                'product' => 'Ce produit ne peut pas être supprimé car des cartons lui sont associés.',
            ]);
        }

        DB::transaction(fn () => $product->delete());

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Produit supprimé avec succès.',
        ]);

        return to_route('products.index');
    }

    private function ensureProductBelongsToCurrentTeam(Product $product): void
    {
        abort_unless(
            $product->team_id === auth()->user()->current_team_id,
            404
        );
    }

    public function attachCarton(
        Request $request,
        Product $product
    ): RedirectResponse {
        $this->ensureProductBelongsToCurrentTeam($product);

        $data = $request->validate([
            'carton_id' => [
                'required',
                'integer',
                Rule::exists('cartons', 'id')
                    ->where('team_id', $product->team_id),
            ],
        ]);

        $carton = Carton::findOrFail($data['carton_id']);
        abort_unless($carton->team_id === $product->team_id, 404);
        $product->cartons()->syncWithoutDetaching([
            $carton->id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Produit associé au carton.',
        ]);

        return back();
    }
}