<?php

namespace App\Http\Controllers;

use App\Models\Category;
use App\Models\Product;
use App\Services\StockService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ProductController extends Controller
{
    public function index(Request $r)
    {
        $products = Product::where('store_id', $r->user()->store_id)->with('category')->when($r->q, fn ($q) => $q->where(fn ($x) => $x->where('name', 'like', '%'.$r->q.'%')->orWhere('barcode', $r->q)->orWhere('sku', $r->q)))->paginate(15);
        $categories = Category::where('store_id', $r->user()->store_id)->get();

        return view('products.index', compact('products', 'categories'));
    }

    public function store(Request $r, StockService $stock)
    {
        $d = $this->validated($r);
        $opening = (int) ($d['stock'] ?? 0);
        $d['stock'] = 0;
        $d['store_id'] = $r->user()->store_id;
        $d['sku'] = $d['sku'] ?: 'AGT-'.str_pad((Product::max('id') ?? 0) + 1, 6, '0', STR_PAD_LEFT);
        if ($r->hasFile('image')) {
            $d['image'] = $r->file('image')->store('products', 'public');
        }$p = Product::create($d);
        if ($opening) {
            $stock->move($p, $opening, 'opening_stock', 'opening', null, 'Stok awal', $r->user()->id);
        }

return back()->with('success', 'Produk ditambahkan.');
    }

    public function update(Request $r, Product $product)
    {
        abort_unless($product->store_id === $r->user()->store_id, 404);
        $d = $this->validated($r, $product->id);
        unset($d['stock']);
        if ($r->hasFile('image')) {
            $d['image'] = $r->file('image')->store('products', 'public');
        }$product->update($d);

        return back()->with('success', 'Produk diperbarui.');
    }

    public function destroy(Request $r, Product $product)
    {
        abort_unless($product->store_id === $r->user()->store_id, 404);
        $product->delete();

        return back()->with('success', 'Produk dihapus.');
    }

    public function show(Request $r, Product $product)
    {
        abort_unless($product->store_id === $r->user()->store_id, 404);
        $product->load(['category', 'movements.user']);

        return view('products.show', compact('product'));
    }

    private function validated(Request $r, $id = null)
    {
        return $r->validate(['barcode' => ['required', Rule::unique('products')->where('store_id', $r->user()->store_id)->ignore($id)], 'sku' => ['nullable', Rule::unique('products')->where('store_id', $r->user()->store_id)->ignore($id)], 'name' => 'required', 'category_id' => 'nullable|exists:categories,id', 'purchase_price' => 'required|numeric|min:0', 'selling_price' => 'required|numeric|min:0', 'stock' => 'nullable|integer|min:0', 'minimum_stock' => 'required|integer|min:0', 'unit' => 'required', 'image' => 'nullable|image|max:2048', 'is_active' => 'nullable|boolean']);
    }
}
