<?php

namespace App\Services;

use App\Models\Carton;
use App\Models\CartonStock;
use App\Models\Color;
use App\Models\Size;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class StockMovementService
{
    public function record(
        Carton $carton,
        array $data,
        ?int $userId
    ): StockMovement {
        return DB::transaction(function () use ($carton, $data, $userId) {
            // Sérialise les mouvements d'un même carton.
            
			$lockedCarton = Carton::query()
				->where('team_id', $carton->team_id)
				->lockForUpdate()
				->findOrFail($carton->id);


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

            
            // Une sortie doit utiliser une variante déjà présente dans ce carton.
            if ($data['type'] === StockMovement::TYPE_EXIT) {
                $stock = CartonStock::query()
                    ->where('carton_id', $lockedCarton->id)
                    ->where('color_id', $color->id)
                    ->where('size_id', $size->id)
                    ->lockForUpdate()
                    ->first();

                if (! $stock) {
                    throw ValidationException::withMessages([
                        'quantity' => 'Cette variante ne figure pas dans ce carton.',
                    ]);
                }
            } else {
                // Une seule ligne par carton / couleur / taille.
                $stock = CartonStock::firstOrCreate(
                    [
                        'carton_id' => $lockedCarton->id,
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
