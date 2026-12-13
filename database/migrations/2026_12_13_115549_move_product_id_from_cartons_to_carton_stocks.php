<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;


return new class extends Migration
{
    
    public function up(): void
    {
        // Ajouter product_id temporairement nullable.
        Schema::table('carton_stocks', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->nullable()
                ->after('carton_id')
                ->constrained('products')
                ->restrictOnDelete();
        });

        // Reprendre le produit actuellement associé à chaque carton.
        DB::table('carton_stocks')
            ->join('cartons', 'cartons.id', '=', 'carton_stocks.carton_id')
            ->update([
                'carton_stocks.product_id' => DB::raw('cartons.product_id'),
            ]);

        // Modifier l'index et rendre product_id obligatoire.
        Schema::table('carton_stocks', function (Blueprint $table) {
            // La clé étrangère carton_id dépend de l'ancien index.
            $table->dropForeign(['carton_id']);
            $table->dropUnique('carton_stock_combination_unique');

            $table->unsignedBigInteger('product_id')
                ->nullable(false)
                ->change();

            $table->unique(
                ['carton_id', 'product_id', 'color_id', 'size_id'],
                'carton_stock_product_combination_unique'
            );

            // Recréer la clé étrangère.
            $table->foreign('carton_id')
                ->references('id')
                ->on('cartons')
                ->restrictOnDelete();
        });

        // Le carton n'appartient désormais plus à un seul produit.
        Schema::table('cartons', function (Blueprint $table) {
            $table->dropForeign(['product_id']);
            $table->dropColumn('product_id');
        });
    }

    public function down(): void
    {
        // Vérifier que l'ancien modèle peut être reconstitué sans perte.
        $incompatibleCartons = DB::table('cartons')
            ->leftJoin(
                'carton_stocks',
                'carton_stocks.carton_id',
                '=',
                'cartons.id'
            )
            ->select('cartons.id')
            ->groupBy('cartons.id')
            ->havingRaw('COUNT(DISTINCT carton_stocks.product_id) <> 1')
            ->exists();

        if ($incompatibleCartons) {
            throw new \RuntimeException(
                'Rollback impossible : au moins un carton est vide ou contient plusieurs produits.'
            );
        }

        // Restaurer le produit sur les cartons.
        Schema::table('cartons', function (Blueprint $table) {
            $table->foreignId('product_id')
                ->nullable()
                ->constrained('products')
                ->restrictOnDelete();
        });

        DB::statement('
            UPDATE cartons
            INNER JOIN (
                SELECT carton_id, MIN(product_id) AS product_id
                FROM carton_stocks
                GROUP BY carton_id
            ) AS stock_products ON stock_products.carton_id = cartons.id
            SET cartons.product_id = stock_products.product_id
        ');

        Schema::table('cartons', function (Blueprint $table) {
            $table->unsignedBigInteger('product_id')
                ->nullable(false)
                ->change();
        });

        // Revenir à l'ancienne clé unique.
        Schema::table('carton_stocks', function (Blueprint $table) {
            $table->dropUnique('carton_stock_product_combination_unique');
            $table->dropForeign(['product_id']);
            $table->dropColumn('product_id');

            $table->unique(
                ['carton_id', 'color_id', 'size_id'],
                'carton_stock_combination_unique'
            );
        });
    }
};