<?php

namespace App\Services;

use App\Models\Product;
use App\Models\Receivable;
use App\Models\Sale;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SaleService
{
    public function __construct(private StockService $stock) {}

    public function checkout(array $data, $user): Sale
    {
        return DB::transaction(function () use ($data, $user) {
            $items = collect($data['items']);
            $subtotal = 0;
            foreach ($items as $row) {
                $p = Product::where('store_id', $user->store_id)->findOrFail($row['product_id']);
                $subtotal += $p->selling_price * $row['quantity'];
            }$discount = min((float) ($data['discount'] ?? 0), $subtotal);
            $total = $subtotal - $discount;
            $paid = $data['payment_method'] === 'transfer' ? $total : min((float) $data['paid_amount'], $total);
            if ($data['payment_method'] === 'cash' && (float) $data['paid_amount'] < $total) {
                throw ValidationException::withMessages(['paid_amount' => 'Jumlah bayar tunai kurang.']);
            }$remaining = $data['payment_method'] === 'credit' ? $total - $paid : 0;
            $date = now();
            $seq = Sale::whereDate('transaction_date', $date)->lockForUpdate()->count() + 1;
            $sale = Sale::create(['store_id' => $user->store_id, 'invoice_number' => 'AGT-POS-'.$date->format('Ymd').'-'.str_pad($seq, 4, '0', STR_PAD_LEFT), 'customer_id' => $data['customer_id'] ?? null, 'user_id' => $user->id, 'transaction_date' => $date, 'subtotal' => $subtotal, 'discount' => $discount, 'grand_total' => $total, 'paid_amount' => $paid, 'change_amount' => $data['payment_method'] === 'cash' ? max(0, (float) $data['paid_amount'] - $total) : 0, 'remaining_amount' => $remaining, 'payment_method' => $data['payment_method'], 'payment_status' => $remaining <= 0 ? 'paid' : ($paid > 0 ? 'partial' : 'unpaid'), 'notes' => $data['notes'] ?? null]);
            foreach ($items as $row) {
                $p = Product::where('store_id', $user->store_id)->findOrFail($row['product_id']);
                $sale->items()->create(['product_id' => $p->id, 'quantity' => $row['quantity'], 'price' => $p->selling_price, 'subtotal' => $p->selling_price * $row['quantity']]);
                $this->stock->move($p, -$row['quantity'], 'sale', 'sale', $sale->id, $sale->invoice_number, $user->id);
            }if ($remaining > 0) {
                Receivable::create(['store_id' => $user->store_id, 'customer_id' => $data['customer_id'], 'sale_id' => $sale->id, 'original_amount' => $total, 'paid_amount' => $paid, 'remaining_amount' => $remaining, 'status' => $paid > 0 ? 'partial' : 'unpaid']);
            }

return $sale;
        });
    }
}
