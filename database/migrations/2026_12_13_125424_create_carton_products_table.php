<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carton_products', function (Blueprint $table) {
            $table->id();

            $table->foreignId('carton_id')
                ->constrained()
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained()
                ->restrictOnDelete();

            $table->timestamps();

            $table->unique(
                ['carton_id', 'product_id'],
                'carton_products_unique'
            );
        });

        DB::table('carton_stocks')
            ->select('carton_id', 'product_id')
            ->distinct()
            ->orderBy('carton_id')
            ->orderBy('product_id')
            ->get()
            ->each(function ($stock) {
                DB::table('carton_products')->insert([
                    'carton_id' => $stock->carton_id,
                    'product_id' => $stock->product_id,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    
    public function down(): void
    {
        $hasUnrepresentableAssociations = DB::table('carton_products')
            ->leftJoin('carton_stocks', function ($join) {
                $join->on('carton_stocks.carton_id', '=', 'carton_products.carton_id')
                    ->on('carton_stocks.product_id', '=', 'carton_products.product_id');
            })
            ->whereNull('carton_stocks.id')
            ->exists();

        $hasMultipleProductsPerCarton = DB::table('carton_products')
            ->select('carton_id')
            ->groupBy('carton_id')
            ->havingRaw('COUNT(DISTINCT product_id) > 1')
            ->exists();

        if ($hasUnrepresentableAssociations || $hasMultipleProductsPerCarton) {
            throw new \RuntimeException(
                'Rollback impossible : certaines associations produit-carton ne peuvent pas être représentées dans l’ancien modèle.'
            );
        }

        Schema::dropIfExists('carton_products');
    }

};