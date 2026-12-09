<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Les produits appartiennent désormais à une équipe.
        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_article_number_unique');

            $table->foreignId('team_id')
                ->nullable()
                ->after('id')
                ->constrained('teams')
                ->restrictOnDelete();
        });

        // Rattacher les produits existants à cyrils-team (ID 1).
        DB::table('products')
            ->whereNull('team_id')
            ->update(['team_id' => 1]);

        Schema::table('products', function (Blueprint $table) {
            $table->unsignedBigInteger('team_id')->nullable(false)->change();

            $table->unique(
                ['team_id', 'article_number'],
                'products_team_article_number_unique'
            );
        });

        // Les cartons appartiennent également à une équipe.
        Schema::table('cartons', function (Blueprint $table) {
            $table->dropUnique('cartons_code_unique');

            $table->foreignId('team_id')
                ->nullable()
                ->after('id')
                ->constrained('teams')
                ->restrictOnDelete();
        });

        // Chaque carton récupère l'équipe de son produit.
        DB::table('cartons')
            ->join('products', 'products.id', '=', 'cartons.product_id')
            ->whereNull('cartons.team_id')
            ->update(['cartons.team_id' => DB::raw('products.team_id')]);

        Schema::table('cartons', function (Blueprint $table) {
            $table->unsignedBigInteger('team_id')->nullable(false)->change();

            $table->unique(
                ['team_id', 'code'],
                'cartons_team_code_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::table('cartons', function (Blueprint $table) {
            $table->dropUnique('cartons_team_code_unique');
            $table->dropForeign(['team_id']);
            $table->dropColumn('team_id');

            $table->unique('code');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropUnique('products_team_article_number_unique');
            $table->dropForeign(['team_id']);
            $table->dropColumn('team_id');

            $table->unique('article_number');
        });
    }
};
