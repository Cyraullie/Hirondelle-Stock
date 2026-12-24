<?php

namespace Database\Seeders;

use App\Models\Plan;
use Illuminate\Database\Seeder;

class PlanSeeder extends Seeder
{
    public function run(): void
    {
        Plan::updateOrCreate(
            ['slug' => 'free'],
            [
                'name' => 'Gratuit',
                'max_products' => 10,
                'max_cartons' => 5,
                'max_users' => 2,
                'monthly_price_cents' => 0,
                'yearly_price_cents' => 0,
                'description' => 'Pour découvrir Hirondelle Stock.',
                'is_active' => true,
                'is_public' => true,
            ]
        );

        Plan::updateOrCreate(
            ['slug' => 'standard'],
            [
                'name' => 'Standard',
                'max_products' => 100,
                'max_cartons' => 50,
                'max_users' => 5,
                'monthly_price_cents' => 990,
                'yearly_price_cents' => 9900,
                'description' => 'Pour les petites entreprises.',
                'is_active' => true,
                'is_public' => true,
            ]
        );

        Plan::updateOrCreate(
            ['slug' => 'premium'],
            [
                'name' => 'Premium',
                'max_products' => null,
                'max_cartons' => null,
                'max_users' => 15,
                'monthly_price_cents' => 1990,
                'yearly_price_cents' => 19900,
                'description' => 'Produits et cartons illimités.',
                'is_active' => true,
                'is_public' => true,
            ]
        );

        $atelier = Plan::query()
            ->where('slug', 'atelier')
            ->first()
            ?? Plan::query()->where('slug', 'unlimited')->first();

        if ($atelier) {
            $atelier->update([
                'name' => 'Atelier',
                'slug' => 'atelier',
                'max_products' => null,
                'max_cartons' => null,
                'max_users' => null,
                'monthly_price_cents' => 0,
                'yearly_price_cents' => 0,
                'description' => 'Formule interne réservée à L’Atelier des Hirondelles.',
                'is_active' => true,
                'is_public' => false,
            ]);
        } else {
            Plan::create([
                'name' => 'Atelier',
                'slug' => 'atelier',
                'max_products' => null,
                'max_cartons' => null,
                'max_users' => null,
                'monthly_price_cents' => 0,
                'yearly_price_cents' => 0,
                'description' => 'Formule interne réservée à L’Atelier des Hirondelles.',
                'is_active' => true,
                'is_public' => false,
            ]);
        }
    }
}
