<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaveProductRequest;
use App\Models\CartonStock;
use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    /**
     * Display products belonging to the current team.
     */
    public function index(Request $request): Response
    {
        $teamId = $request->user()->current_team_id;
        $search = $request->string('search')->trim()->toString();

        $products = Product::query()
            ->where('team_id', $teamId)
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('article_number', 'like', "%{$search}%")
                        ->orWhere('designation', 'like', "%{$search}%");
                });
            })
           ->withCount([
				'cartons' => fn ($query) => $query->where('team_id', $teamId),
			])
			->selectSub(
				CartonStock::query()
					->join('cartons', 'carton_stocks.carton_id', '=', 'cartons.id')
					->selectRaw('COALESCE(SUM(carton_stocks.quantity), 0)')
					->whereColumn('cartons.product_id', 'products.id')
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

    /**
     * Show the product creation form.
     */
    public function create(): Response
    {
        return Inertia::render('products/create');
    }

    /**
     * Store a new product in the current team.
     */
    public function store(SaveProductRequest $request): RedirectResponse
    {
        $product = Product::create([
            ...$request->validated(),
            'team_id' => $request->user()->current_team_id,
        ]);

        Inertia::flash('toast', [
            'type' => 'success',
            'message' => 'Produit créé avec succès.',
        ]);

        return to_route('products.show', $product);
    }

    /**
     * Display a product and its stock.
     */
    public function show(Product $product): Response
    {
        $this->ensureProductBelongsToCurrentTeam($product);

        $teamId = auth()->user()->current_team_id;

		$product->load([
			'cartons' => fn ($query) => $query
				->where('team_id', $teamId)
				->withSum('stocks', 'quantity')
				->orderBy('code'),
		]);

        $stockByVariant = CartonStock::query()
            ->whereHas('carton', fn ($query) => $query
				->where('product_id', $product->id)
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

        return Inertia::render('products/show', [
            'product' => [
                'id' => $product->id,
                'article_number' => $product->article_number,
                'designation' => $product->designation,
                'description' => $product->description,
                'total_quantity' => $stockByVariant->sum('quantity'),
                'cartons' => $product->cartons->map(fn ($carton) => [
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
        ]);
    }

    /**
     * Show the product edit form.
     */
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

    /**
     * Update a product.
     */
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

    /**
     * Delete a product if it has no cartons.
     */
    public function destroy(Product $product): RedirectResponse
    {
        $this->ensureProductBelongsToCurrentTeam($product);

        if ($product->cartons()->exists()) {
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

    /**
     * Ensure that a product belongs to the current team.
     */
    private function ensureProductBelongsToCurrentTeam(Product $product): void
    {
        abort_unless(
            $product->team_id === auth()->user()->current_team_id,
            404
        );
    }
}
