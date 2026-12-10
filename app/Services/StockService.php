<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/** The one place that changes stock. Every change is recorded and stock never goes below zero. */
class StockService
{
    public static function change(int $productId, int $change, string $type, string $reason): void
    {
        DB::transaction(function () use ($productId, $change, $type, $reason) {
            $product = Product::lockForUpdate()->findOrFail($productId);
            self::record($product, $product->stock_quantity + $change, $type, $reason);
        });
    }

    public static function setTo(int $productId, int $newStock, string $reason): void
    {
        DB::transaction(function () use ($productId, $newStock, $reason) {
            $product = Product::lockForUpdate()->findOrFail($productId);
            self::record($product, $newStock, 'adjustment', $reason);
        });
    }

    private static function record(Product $product, int $new, string $type, string $reason): void
    {
        $previous = (int) $product->stock_quantity;

        if ($new < 0) {
            throw ValidationException::withMessages(['quantity' => "Not enough stock for {$product->name}."]);
        }
        if ($new === $previous) {
            throw ValidationException::withMessages(['quantity' => 'The stock did not change.']);
        }

        $product->update(['stock_quantity' => $new]);
        $product->stockMovements()->create([
            'user_id' => auth()->id(),
            'type' => $type,
            'quantity' => $new - $previous,
            'previous_stock' => $previous,
            'new_stock' => $new,
            'reason' => $reason,
        ]);
    }
}
