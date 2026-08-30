<?php

namespace App\Http\Controllers;

use App\Http\Requests\AdjustmentRequest;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class StockController extends Controller
{
    public function index(Request $r)
    {
        $products = Product::where('store_id', $r->user()->store_id)->orderBy('name')->get();

        return view('stock.adjustment', compact('products'));
    }

    public function store(AdjustmentRequest $r, StockService $s)
    {
        DB::transaction(function () use ($r, $s) {
            $d = $r->validated();
            $p = Product::where('store_id', $r->user()->store_id)->findOrFail($d['product_id']);
            $qty = $d['direction'] === 'in' ? $d['quantity'] : -$d['quantity'];
            $s->move($p, $qty, $d['direction'] === 'in' ? 'adjustment_in' : 'adjustment_out', 'adjustment', null, $d['reason'].($d['notes'] ? ' - '.$d['notes'] : ''), $r->user()->id);
        });

        return back()->with('success','Stok berhasil disesuaikan.');
    }
}
