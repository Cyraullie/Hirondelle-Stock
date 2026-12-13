<?php

namespace App\Services;

use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Product;
use App\Models\Size;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    public function record(
        Product $product,
        Carton $carton,
        array $data,
        ?int $userId
    ): StockMovement {
        return DB::transaction(function () use (
            $product,
            $carton,
            $data,
            $userId
        ) {
            if ($product->team_id !== $carton->team_id) {
                abort(404);
            }

            $lockedCarton = Carton::query()
                ->where('team_id', $carton->team_id)
                ->lockForUpdate()
                ->findOrFail($carton->id);
            $lockedCarton->products()->syncWithoutDetaching([
                $product->id,
            ]);
            $color = isset($data['color_id'])
                ? Color::findOrFail($data['color_id'])
                : Color::firstOrCreate([
                    'name' => trim($data['new_color']),
                ]);

            $size = isset($data['size_id'])
                ? Size::findOrFail($data['size_id'])
                : Size::firstOrCreate([
                    'name' => trim($data['new_size']),
                ]);

            $stockQuery = CartonStock::query()
                ->where('carton_id', $lockedCarton->id)
                ->where('product_id', $product->id)
                ->where('color_id', $color->id)
                ->where('size_id', $size->id);

            if ($data['type'] === StockMovement::TYPE_EXIT) {
                $stock = $stockQuery
                    ->lockForUpdate()
                    ->first();

                if (! $stock) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Cette variante de ce produit ne figure pas dans ce carton.',
                    ]);
                }
            } else {
                $stock = CartonStock::firstOrCreate(
                    [
                        'carton_id' => $lockedCarton->id,
                        'product_id' => $product->id,
                        'color_id' => $color->id,
                        'size_id' => $size->id,
                    ],
                    ['quantity' => 0]
                );

                $stock = CartonStock::query()
                    ->lockForUpdate()
                    ->findOrFail($stock->id);
            }

            $before = $stock->quantity;
            $quantity = (int) $data['quantity'];

            $delta = match ($data['type']) {
                StockMovement::TYPE_ENTRY => $quantity,
                StockMovement::TYPE_EXIT => -$quantity,
                default => throw ValidationException::withMessages([
                    'type' => 'Type de mouvement invalide.',
                ]),
            };

            $after = $before + $delta;

            if ($after < 0) {
                throw ValidationException::withMessages([
                    'quantity' => "Stock insuffisant. Quantité disponible : {$before}.",
                ]);
            }

            $stock->update([
                'quantity' => $after,
            ]);

            return StockMovement::create([
                'carton_stock_id' => $stock->id,
                'user_id' => $userId,
                'type' => $data['type'],
                'quantity_delta' => $delta,
                'quantity_before' => $before,
                'quantity_after' => $after,
                'reason' => $data['reason'] ?? null,
            ]);
        });
    }
}
