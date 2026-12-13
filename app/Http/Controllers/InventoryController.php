<?php

namespace App\Http\Controllers;

use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class InventoryController extends Controller
{
    public function __invoke(Request $request): Response
    {
        $teamId = $request->user()->current_team_id;

        $search = $request->string('search')->trim()->toString();

        $productId = $request->integer('product_id') ?: null;
        $colorId = $request->integer('color_id') ?: null;
        $sizeId = $request->integer('size_id') ?: null;

        $stocksQuery = CartonStock::query()
            ->join('cartons', 'carton_stocks.carton_id', '=', 'cartons.id')
            ->join('products', 'carton_stocks.product_id', '=', 'products.id')
            ->join('colors', 'carton_stocks.color_id', '=', 'colors.id')
            ->join('sizes', 'carton_stocks.size_id', '=', 'sizes.id')
            ->where('products.team_id', $teamId)
            ->where('cartons.team_id', $teamId)
            ->where('carton_stocks.quantity', '>', 0)
            ->select([
                'carton_stocks.id',
                'carton_stocks.quantity',
                'products.id as product_id',
                'products.article_number',
                'products.designation',
                'cartons.id as carton_id',
                'cartons.code as carton_code',
                'colors.name as color',
                'sizes.name as size',
            ]);

        $stocksQuery
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('products.article_number', 'like', "%{$search}%")
                        ->orWhere('products.designation', 'like', "%{$search}%")
                        ->orWhere('cartons.code', 'like', "%{$search}%");
                });
            })
            ->when($productId, fn ($query) => $query->where('products.id', $productId))
            ->when($colorId, fn ($query) => $query->where('colors.id', $colorId))
            ->when($sizeId, fn ($query) => $query->where('sizes.id', $sizeId));

        $totalQuantity = (int) (clone $stocksQuery)
            ->sum('carton_stocks.quantity');

        $stocks = $stocksQuery
            ->orderBy('products.designation')
            ->orderBy('cartons.code')
            ->orderBy('colors.name')
            ->orderBy('sizes.name')
            ->paginate(25)
            ->withQueryString();

        return Inertia::render('inventory/index', [
            'stocks' => $stocks,
            'totalQuantity' => $totalQuantity,
            'filters' => [
                'search' => $search,
                'product_id' => $productId,
                'color_id' => $colorId,
                'size_id' => $sizeId,
            ],
            'products' => Product::query()
                ->where('team_id', $teamId)
                ->orderBy('designation')
                ->get(['id', 'article_number', 'designation']),
            'colors' => Color::query()
                ->orderBy('name')
                ->get(['id', 'name']),
            'sizes' => Size::query()
                ->orderBy('name')
                ->get(['id', 'name']),
        ]);
    }
}