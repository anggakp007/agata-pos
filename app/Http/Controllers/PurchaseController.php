<?php

namespace App\Http\Controllers;

use App\Http\Requests\PurchaseRequest;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Services\PurchaseService;
use Illuminate\Http\Request;

class PurchaseController extends Controller
{
    public function index(Request $r)
    {
        $purchases = Purchase::where('store_id', $r->user()->store_id)->with(['supplier', 'user'])->latest('transaction_date')->paginate(20);

        return view('purchases.index', compact('purchases'));
    }

    public function create(Request $r)
    {
        $products = Product::where('store_id', $r->user()->store_id)->with('units')->orderBy('name')->get();
        $suppliers = Supplier::where('store_id', $r->user()->store_id)->orderBy('name')->get();

        return view('purchases.create', compact('products', 'suppliers'));
    }

    public function store(PurchaseRequest $r, PurchaseService $s)
    {
        $p = $s->create($r->validated(), $r->user());

        return redirect()->route('purchases.show', $p)->with('success', 'Pembelian disimpan.');
    }

    public function show(Request $r, Purchase $purchase)
    {
        abort_unless($purchase->store_id === $r->user()->store_id, 404);
        $purchase->load(['items.product', 'supplier', 'user']);

        return view('purchases.show', compact('purchase'));
    }
}
