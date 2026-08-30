<?php

namespace App\Http\Controllers;

use App\Models\Payable;
use App\Models\Product;
use App\Models\Receivable;
use App\Models\Sale;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class ReportController extends Controller
{
    public function sales(Request $r)
    {
        $from = Carbon::parse($r->from ?: today()->startOfMonth())->startOfDay();
        $to = Carbon::parse($r->to ?: today())->endOfDay();
        $q = Sale::where('store_id', $r->user()->store_id)->whereBetween('transaction_date', [$from, $to]);
        $sales = (clone $q)->with('customer')->latest('transaction_date')->get();
        $summary = ['transactions' => $sales->count(), 'revenue' => $sales->sum('grand_total'), 'cash' => $sales->where('payment_method', 'cash')->sum('grand_total'), 'transfer' => $sales->where('payment_method', 'transfer')->sum('grand_total'), 'credit' => $sales->where('payment_method', 'credit')->sum('grand_total')];

        return view('reports.sales', compact('sales', 'summary'));
    }

    public function stock(Request $r)
    {
        $products = Product::where('store_id', $r->user()->store_id)->with('category')->get();

        return view('reports.stock', compact('products'));
    }

    public function debts(Request $r, string $type)
    {
        $rows = $type === 'receivables' ? Receivable::where('store_id', $r->user()->store_id)->with(['customer', 'sale'])->get() : Payable::where('store_id', $r->user()->store_id)->with(['supplier', 'purchase'])->get();

        return view('reports.debts', compact('rows','type'));
    }
}
