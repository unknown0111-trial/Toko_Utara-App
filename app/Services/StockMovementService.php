<?php

namespace App\Services;

use App\Models\StockMovement;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Modules\Product\Entities\Product;

class StockMovementService
{
    /**
     * Record a stock movement and update product quantity atomically.
     *
     * $direction: IN or OUT
     */
    public function record(
        int $productId,
        int $quantity,
        string $direction,
        string $movementType,
        ?string $referenceType = null,
        ?int $referenceId = null,
        ?string $note = null
    ): StockMovement {
        if ($quantity <= 0) {
            throw ValidationException::withMessages([
                'quantity' => 'Jumlah pergerakan stok harus lebih dari nol.',
            ]);
        }

        $direction = strtoupper($direction);

        if (!in_array($direction, ['IN', 'OUT'], true)) {
            throw new \InvalidArgumentException('Arah pergerakan stok tidak valid.');
        }

        return DB::transaction(function () use (
            $productId,
            $quantity,
            $direction,
            $movementType,
            $referenceType,
            $referenceId,
            $note
        ) {
            $product = Product::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            $stockBefore = (int) $product->product_quantity;

            $stockAfter = $direction === 'IN'
                ? $stockBefore + $quantity
                : $stockBefore - $quantity;

            if ($stockAfter < 0) {
                throw ValidationException::withMessages([
                    'stock' => sprintf(
                        'Stok %s tidak mencukupi. Tersedia: %d, dibutuhkan: %d.',
                        $product->product_name,
                        $stockBefore,
                        $quantity
                    ),
                ]);
            }

            $product->product_quantity = $stockAfter;
            $product->save();

            return StockMovement::create([
                'product_id' => $product->id,
                'product_name' => $product->product_name,
                'movement_type' => $movementType,
                'quantity' => $quantity,
                'stock_before' => $stockBefore,
                'stock_after' => $stockAfter,
                'reference_type' => $referenceType,
                'reference_id' => $referenceId,
                'note' => $note,
                'created_by' => Auth::id(),
            ]);
        });
    }
}
