<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $now = now();

        DB::table('plans')->insertOrIgnore([
            [
                'name' => 'Gratuit',
                'slug' => 'free',
                'max_products' => 10,
                'max_cartons' => 5,
                'max_users' => 2,
                'description' => 'Formule gratuite avec des limites de stockage.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'name' => 'Illimité',
                'slug' => 'unlimited',
                'max_products' => null,
                'max_cartons' => null,
                'max_users' => null,
                'description' => 'Accès sans limite.',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);

        $freePlanId = DB::table('plans')
            ->where('slug', 'free')
            ->value('id');

        Schema::table('teams', function (Blueprint $table) {
            $table->foreignId('plan_id')
                ->nullable()
                ->after('id')
                ->constrained('plans')
                ->restrictOnDelete();
        });

        DB::table('teams')
            ->whereNull('plan_id')
            ->update(['plan_id' => $freePlanId]);
    }

    public function down(): void
    {
        Schema::table('teams', function (Blueprint $table) {
            $table->dropConstrainedForeignId('plan_id');
        });

        DB::table('plans')
            ->whereIn('slug', ['free', 'unlimited'])
            ->delete();
    }
};