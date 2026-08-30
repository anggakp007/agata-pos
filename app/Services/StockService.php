<?php

namespace App\Services;

use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Validation\ValidationException;

class StockService
{
    public function move(Product $product, int $quantity, string $type, string $referenceType, $referenceId = null, ?string $notes = null, ?int $userId = null): StockMovement
    {
        $product = Product::query()->lockForUpdate()->findOrFail($product->id);
        $before = $product->stock;
        $after = $before + $quantity;
        if ($after < 0) {
            throw ValidationException::withMessages(['stock' => "Stok {$product->name} tidak mencukupi (tersedia {$before})."]);
        } $product->update(['stock' => $after]);

        return StockMovement::create(['store_id' => $product->store_id, 'product_id' => $product->id, 'reference_type' => $referenceType, 'reference_id' => $referenceId, 'movement_type' => $type, 'quantity' => $quantity, 'stock_before' => $before, 'stock_after' => $after, 'notes' => $notes, 'user_id' => $userId]);
    }
}
