<?php

namespace App\Http\Controllers;

use App\Http\Requests\SaleRequest;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Services\SaleService;
use Illuminate\Http\Request;

class PosController extends Controller
{
    public function index(Request $r)
    {
        $products = Product::where('store_id', $r->user()->store_id)->where('is_active', true)->where('stock', '>', 0)->orderBy('name')->get();
        $customers = Customer::where('store_id', $r->user()->store_id)->orderBy('name')->get();

        return view('pos.index', compact('products', 'customers'));
    }

    public function search(Request $r)
    {
        $term = $r->validate(['q' => 'required|string'])['q'];

        return Product::where('store_id', $r->user()->store_id)->where('is_active', true)->where(fn ($q) => $q->where('barcode', $term)->orWhere('sku', 'like', '%'.$term.'%')->orWhere('name', 'like', '%'.$term.'%'))->limit(20)->get(['id', 'name', 'barcode', 'sku', 'selling_price', 'stock', 'unit']);
    }

    public function checkout(SaleRequest $r, SaleService $service)
    {
        $sale = $service->checkout($r->validated(), $r->user());

        return response()->json(['redirect' => route('sales.show', $sale)]);
    }

    public function sales(Request $r)
    {
        $sales = Sale::where('store_id', $r->user()->store_id)->with(['customer', 'user'])->when($r->from, fn ($q) => $q->whereDate('transaction_date', '>=', $r->from))->when($r->to, fn ($q) => $q->whereDate('transaction_date', '<=', $r->to))->when($r->customer_id, fn ($q) => $q->where('customer_id', $r->customer_id))->when($r->payment_method, fn ($q) => $q->where('payment_method', $r->payment_method))->when($r->payment_status, fn ($q) => $q->where('payment_status', $r->payment_status))->latest('transaction_date')->paginate(20)->withQueryString();
        $customers = Customer::where('store_id', $r->user()->store_id)->get();

        return view('sales.index', compact('sales', 'customers'));
    }

    public function show(Request $r, Sale $sale)
    {
        abort_unless($sale->store_id === $r->user()->store_id, 404);
        $sale->load(['items.product', 'customer', 'user']);

        return view('sales.show',compact('sale'));
    }
}
