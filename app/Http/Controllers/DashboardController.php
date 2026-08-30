<?php

namespace App\Http\Controllers;

use App\Models\Payable;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\Sale;

class DashboardController extends Controller
{
    public function __invoke()
    {
        $store = auth()->user()->store_id;
        $today = Sale::where('store_id', $store)->whereDate('transaction_date', today())->where('status', 'completed');

        return view('dashboard', ['todaySales' => (clone $today)->sum('grand_total'), 'todayCount' => (clone $today)->count(), 'receivables' => Receivable::where('store_id', $store)->sum('remaining_amount'), 'payables' => Payable::where('store_id', $store)->sum('remaining_amount'), 'productCount' => Product::where('store_id', $store)->count(), 'lowStock' => Product::where('store_id', $store)->whereColumn('stock', '<=', 'minimum_stock')->get(), 'recent' => (clone $today)->with('customer')->latest('transaction_date')->limit(5)->get()]);
    }
}
