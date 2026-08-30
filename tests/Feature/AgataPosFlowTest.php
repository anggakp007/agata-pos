<?php

namespace Tests\Feature;

use App\Models\Customer;
use App\Models\Product;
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
        $this->actingAs($cashier)->get('/products')->assertForbidden();
        $this->actingAs($cashier)->get('/master/customers')->assertOk();
    }

    public function test_barcode_search_returns_product_without_page_reload(): void
    {
        $user = User::where('role', 'cashier')->first();
        $p = Product::first();
        $this->actingAs($user)->getJson('/pos/search?q='.$p->barcode)->assertOk()->assertJsonFragment(['barcode' => $p->barcode]);
    }
}
