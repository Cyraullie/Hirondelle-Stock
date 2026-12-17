<?php

namespace App\Http\Controllers;

use App\Models\Product;
use Illuminate\Http\RedirectResponse;
use Inertia\Inertia;
use Inertia\Response;

class ScannerController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('scanner/index');
    }

    public function lookup(string $barcode): RedirectResponse
    {
        $product = Product::query()
            ->where('team_id', auth()->user()->current_team_id)
            ->where('barcode', $barcode)
            ->firstOrFail();

        return to_route('products.stock-movement', $product);
    }
}