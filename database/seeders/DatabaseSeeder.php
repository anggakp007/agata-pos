<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\Store;
use App\Models\Supplier;
use App\Models\User;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $store = Store::create(['name' => 'Toko Demo AGATA POS', 'address' => 'Jl. Demo No. 1, Indonesia', 'phone' => '0812-0000-0000', 'email' => 'demo@agatapos.test']);
        $admin = User::create(['store_id' => $store->id, 'name' => 'Admin AGATA', 'email' => 'admin@agatapos.test', 'password' => 'password', 'role' => 'admin']);
        User::create(['store_id' => $store->id, 'name' => 'Kasir AGATA', 'email' => 'kasir@agatapos.test', 'password' => 'password', 'role' => 'cashier']);
        $categories = collect(['Makanan', 'Minuman', 'Sembako', 'Rokok', 'Kebutuhan Rumah'])->mapWithKeys(fn ($n) => [$n => Category::create(['store_id' => $store->id, 'name' => $n])]);
        $customer = Customer::create(['store_id' => $store->id, 'name' => 'Umum']);
        Customer::create(['store_id' => $store->id, 'name' => 'Budi Santoso', 'phone' => '081234567890', 'address' => 'Sekitar toko']);
        Customer::create(['store_id' => $store->id, 'name' => 'Siti Aminah', 'phone' => '081298765432']);
        $supplier = Supplier::create(['store_id' => $store->id, 'name' => 'Supplier Makmur', 'phone' => '081311112222', 'address' => 'Kota setempat']);
        Supplier::create(['store_id' => $store->id, 'name' => 'Distributor Sejahtera', 'phone' => '081333334444']);
        $data = [['Indomie Goreng', 'Makanan', 3200, 4000, 100], ['Indomie Soto', 'Makanan', 3200, 4000, 80], ['Aqua 600ml', 'Minuman', 2500, 3500, 60], ['Teh Botol', 'Minuman', 3500, 5000, 45], ['Kopi ABC', 'Minuman', 1500, 2500, 90], ['Gula 1kg', 'Sembako', 15500, 18000, 35], ['Minyak Goreng 1L', 'Sembako', 17000, 19500, 30], ['Beras 5kg', 'Sembako', 68000, 75000, 20], ['Rokok Filter', 'Rokok', 25000, 28000, 25], ['Sabun Mandi', 'Kebutuhan Rumah', 3500, 5000, 40], ['Deterjen 800g', 'Kebutuhan Rumah', 16000, 19000, 22], ['Susu UHT', 'Minuman', 5500, 7500, 38], ['Biskuit Kelapa', 'Makanan', 7000, 9000, 32], ['Telur 1kg', 'Sembako', 26000, 30000, 18], ['Tisu Gulung', 'Kebutuhan Rumah', 8000, 11000, 28]];
        $stock = app(StockService::class);
        $products = collect();
        foreach ($data as $i => $d) {
            $p = Product::create(['store_id' => $store->id, 'category_id' => $categories[$d[1]]->id, 'barcode' => '8999999'.str_pad($i + 1, 5, '0', STR_PAD_LEFT), 'sku' => 'AGT-'.str_pad($i + 1, 6, '0', STR_PAD_LEFT), 'name' => $d[0], 'purchase_price' => $d[2], 'selling_price' => $d[3], 'stock' => 0, 'minimum_stock' => 10, 'unit' => 'pcs']);
            $stock->move($p, $d[4], 'opening_stock', 'opening', null, 'Stok awal demo', $admin->id);
            $products->push($p);
        }
        $products[0]->units()->create([
            'name' => 'Dus',
            'conversion_factor' => 50,
            'barcode' => '2899999900001',
            'purchase_price' => 160000,
            'selling_price' => 190000,
        ]);
        app(SaleService::class)->checkout(['items' => [['product_id' => $products[0]->id, 'quantity' => 2], ['product_id' => $products[2]->id, 'quantity' => 1]], 'customer_id' => $customer->id, 'payment_method' => 'cash', 'paid_amount' => 20000, 'discount' => 0], $admin);
        app(PurchaseService::class)->create(['supplier_id' => $supplier->id, 'items' => [['product_id' => $products[0]->id, 'quantity' => 50, 'purchase_price' => 3200]], 'paid_amount' => 100000, 'notes' => 'Restock demo'], $admin);
    }
}
