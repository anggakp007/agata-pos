<?php

namespace App\Services;

use App\Models\Payable;
use App\Models\Product;
use App\Models\Purchase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PurchaseService
{
    public function __construct(private StockService $stock) {}

    public function create(array $data, $user): Purchase
    {
        return DB::transaction(function () use ($data, $user) {
            $subtotal = collect($data['items'])->sum(fn ($i) => $i['quantity'] * $i['purchase_price']);
            $paid = min((float) $data['paid_amount'], $subtotal);
            if ((float) $data['paid_amount'] > $subtotal) {
                throw ValidationException::withMessages(['paid_amount' => 'Pembayaran melebihi total pembelian.']);
            }$remaining = $subtotal - $paid;
            $date = now();
            $seq = Purchase::whereDate('transaction_date', $date)->lockForUpdate()->count() + 1;
            $purchase = Purchase::create(['store_id' => $user->store_id, 'purchase_number' => 'PUR-'.$date->format('Ymd').'-'.str_pad($seq, 4, '0', STR_PAD_LEFT), 'supplier_id' => $data['supplier_id'], 'user_id' => $user->id, 'transaction_date' => $date, 'subtotal' => $subtotal, 'grand_total' => $subtotal, 'paid_amount' => $paid, 'remaining_amount' => $remaining, 'payment_status' => $remaining <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'), 'notes' => $data['notes'] ?? null]);
            foreach ($data['items'] as $row) {
                $p = Product::where('store_id', $user->store_id)->findOrFail($row['product_id']);
                $purchase->items()->create(['product_id' => $p->id, 'quantity' => $row['quantity'], 'purchase_price' => $row['purchase_price'], 'subtotal' => $row['quantity'] * $row['purchase_price']]);
                $p->update(['purchase_price' => $row['purchase_price']]);
                $this->stock->move($p, $row['quantity'], 'purchase', 'purchase', $purchase->id, $purchase->purchase_number, $user->id);
            }if ($remaining > 0) {
                Payable::create(['store_id' => $user->store_id, 'supplier_id' => $data['supplier_id'], 'purchase_id' => $purchase->id, 'original_amount' => $subtotal, 'paid_amount' => $paid, 'remaining_amount' => $remaining, 'status' => $paid > 0 ? 'partial' : 'unpaid']);
            }

return $purchase;
        });
    }
}
