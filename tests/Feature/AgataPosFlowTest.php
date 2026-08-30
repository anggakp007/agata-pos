<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use App\Services\DebtService;
use App\Services\PurchaseService;
use App\Services\SaleService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AgataPosFlowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_sale_purchase_debts_and_adjustment_update_stock_ledgers(): void
    {
        $admin = User::where('role', 'admin')->first();
        $product = Product::where('name', 'Indomie Goreng')->first();
        $start = $product->stock;
        $sale = app(SaleService::class)->checkout(['items' => [['product_id' => $product->id, 'quantity' => 2]], 'customer_id' => Customer::where('name', 'Budi Santoso')->first()->id, 'payment_method' => 'credit', 'paid_amount' => 4000, 'discount' => 0], $admin);
        $this->assertSame($start - 2, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['reference_id' => $sale->id, 'movement_type' => 'sale', 'quantity' => -2]);
        $receivable = $sale->receivable;
        $this->assertEquals(4000, $receivable->remaining_amount);
        app(DebtService::class)->payReceivable($receivable, ['amount' => 2000, 'payment_method' => 'cash', 'payment_date' => today(), 'notes' => null], $admin);
        $this->assertEquals(2000, $receivable->fresh()->remaining_amount);
        $purchase = app(PurchaseService::class)->create(['supplier_id' => Supplier::first()->id, 'items' => [['product_id' => $product->id, 'quantity' => 50, 'purchase_price' => 3200]], 'paid_amount' => 60000], $admin);
        $this->assertSame($start + 48, $product->fresh()->stock);
        $this->assertDatabaseHas('stock_movements', ['reference_id' => $purchase->id, 'movement_type' => 'purchase', 'quantity' => 50]);
        $payable = $purchase->payable;
        $this->assertEquals(100000, $payable->remaining_amount);
        app(DebtService::class)->payPayable($payable, ['amount' => 20000, 'payment_method' => 'transfer', 'payment_date' => today(), 'notes' => null], $admin);
        $this->assertEquals(80000, $payable->fresh()->remaining_amount);
        app(StockService::class)->move($product, -3, 'adjustment_out', 'adjustment', null, 'Barang rusak', $admin->id);
        $this->assertSame($start + 45, $product->fresh()->stock);
    }

    public function test_routes_render_and_cashier_role_is_restricted(): void
    {
        $admin = User::where('role', 'admin')->first();
        foreach (['/dashboard', '/pos', '/sales', '/products', '/purchases', '/receivables', '/payables', '/reports/sales', '/reports/stock'] as $url) {
            $this->actingAs($admin)->get($url)->assertOk();
        }$cashier = User::where('role', 'cashier')->first();
        $this->actingAs($admin)->get('/products/'.Product::first()->id.'/edit')->assertOk();
        $this->actingAs($cashier)->get('/products')->assertForbidden();
        $this->actingAs($cashier)->get('/master/customers')->assertOk();
    }

    public function test_barcode_search_returns_product_without_page_reload(): void
    {
        $user = User::where('role', 'cashier')->first();
        $p = Product::first();
        $this->actingAs($user)->getJson('/pos/search?q='.$p->barcode)->assertOk()->assertJsonFragment(['barcode' => $p->barcode]);
    }

    public function test_purchase_packaging_is_converted_to_base_stock(): void
    {
        $admin = User::where('role', 'admin')->first();
        $product = Product::where('name', 'Indomie Goreng')->with('units')->first();
        $box = $product->units->firstWhere('name', 'Dus');
        $stockBefore = $product->stock;

        $purchase = app(PurchaseService::class)->create([
            'supplier_id' => Supplier::first()->id,
            'items' => [[
                'product_id' => $product->id,
                'product_unit_id' => $box->id,
                'quantity' => 2,
                'purchase_price' => 160000,
            ]],
            'paid_amount' => 320000,
        ], $admin);

        $this->assertSame($stockBefore + 100, $product->fresh()->stock);
        $this->assertDatabaseHas('purchase_items', [
            'purchase_id' => $purchase->id,
            'unit_name' => 'Dus',
            'conversion_factor' => 50,
            'base_quantity' => 100,
        ]);
        $this->assertDatabaseHas('stock_movements', [
            'reference_id' => $purchase->id,
            'movement_type' => 'purchase',
            'quantity' => 100,
        ]);
    }

    public function test_product_create_and_update_redirect_to_product_list(): void
    {
        $admin = User::where('role', 'admin')->first();
        $payload = [
            'barcode' => '8990000000999',
            'sku' => 'AGT-TEST-999',
            'name' => 'Produk Redirect Test',
            'purchase_price' => 1000,
            'selling_price' => 1500,
            'stock' => 10,
            'minimum_stock' => 2,
            'unit' => 'pcs',
        ];

        $this->actingAs($admin)->post(route('products.store'), $payload)
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');

        $product = Product::where('sku', 'AGT-TEST-999')->firstOrFail();
        $payload['name'] = 'Produk Redirect Diperbarui';
        unset($payload['stock']);

        $this->actingAs($admin)->put(route('products.update', $product), $payload)
            ->assertRedirect(route('products.index'))
            ->assertSessionHas('success');
    }

    public function test_sales_list_exposes_direct_print_action(): void
    {
        $admin = User::where('role', 'admin')->first();
        $sale = Sale::firstOrFail();

        $this->actingAs($admin)->get(route('sales.index'))
            ->assertOk()
            ->assertSee(route('sales.show', ['sale' => $sale, 'print' => 1]), false)
            ->assertSee('Cetak invoice');

        $this->actingAs($admin)->get(route('sales.show', ['sale' => $sale, 'print' => 1]))
            ->assertOk()
            ->assertSee('window.print()', false);
    }

    public function test_pos_exposes_keyboard_and_touch_controls(): void
    {
        $cashier = User::where('role', 'cashier')->first();

        $this->actingAs($cashier)->get(route('pos'))
            ->assertOk()
            ->assertSee('F2')
            ->assertSee('F4')
            ->assertSee('ArrowDown')
            ->assertSee('touch-action:manipulation', false)
            ->assertSee('aria-label="Scan barcode atau cari produk"', false);
    }

    public function test_all_master_lists_use_only_their_valid_relationships(): void
    {
        $admin = User::where('role', 'admin')->first();

        $this->actingAs($admin)->get(route('master.index', 'categories'))
            ->assertOk()
            ->assertSee('Makanan');

        $this->actingAs($admin)->get(route('customers.manage'))
            ->assertOk()
            ->assertSee('Umum');

        $this->actingAs($admin)->get(route('master.index', 'suppliers'))
            ->assertOk()
            ->assertSee('Supplier Makmur');
    }
}
