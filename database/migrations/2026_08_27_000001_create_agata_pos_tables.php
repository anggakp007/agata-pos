<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stores', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->text('address')->nullable();
            $t->string('phone')->nullable();
            $t->string('email')->nullable();
            $t->string('logo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });
        Schema::table('users', fn (Blueprint $t) => $t->foreign('store_id')->references('id')->on('stores')->nullOnDelete());
        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->string('name');
            $t->text('description')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $t->string('barcode');
            $t->string('sku');
            $t->string('name');
            $t->decimal('purchase_price', 15, 2)->default(0);
            $t->decimal('selling_price', 15, 2)->default(0);
            $t->integer('stock')->default(0);
            $t->integer('minimum_stock')->default(0);
            $t->string('unit')->default('pcs');
            $t->string('image')->nullable();
            $t->boolean('is_active')->default(true);
            $t->softDeletes();
            $t->timestamps();
            $t->unique(['store_id', 'barcode']);
            $t->unique(['store_id', 'sku']);
        });
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->text('address')->nullable();
            $t->text('notes')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('suppliers', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->string('name');
            $t->string('phone')->nullable();
            $t->text('address')->nullable();
            $t->text('notes')->nullable();
            $t->softDeletes();
            $t->timestamps();
        });
        Schema::create('sales', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->string('invoice_number')->unique();
            $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('user_id')->constrained();
            $t->dateTime('transaction_date');
            $t->decimal('subtotal', 15, 2);
            $t->decimal('discount', 15, 2)->default(0);
            $t->decimal('grand_total', 15, 2);
            $t->decimal('paid_amount', 15, 2);
            $t->decimal('change_amount', 15, 2)->default(0);
            $t->decimal('remaining_amount', 15, 2)->default(0);
            $t->string('payment_method');
            $t->string('payment_status');
            $t->string('status')->default('completed');
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('sale_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('sale_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->integer('quantity');
            $t->decimal('price', 15, 2);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });
        Schema::create('purchases', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->string('purchase_number')->unique();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('user_id')->constrained();
            $t->dateTime('transaction_date');
            $t->decimal('subtotal', 15, 2);
            $t->decimal('grand_total', 15, 2);
            $t->decimal('paid_amount', 15, 2);
            $t->decimal('remaining_amount', 15, 2)->default(0);
            $t->string('payment_status');
            $t->string('status')->default('completed');
            $t->text('notes')->nullable();
            $t->timestamps();
        });
        Schema::create('purchase_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('purchase_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->integer('quantity');
            $t->decimal('purchase_price', 15, 2);
            $t->decimal('subtotal', 15, 2);
            $t->timestamps();
        });
        Schema::create('receivables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->foreignId('customer_id')->constrained();
            $t->foreignId('sale_id')->unique()->constrained();
            $t->decimal('original_amount', 15, 2);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('remaining_amount', 15, 2);
            $t->string('status');
            $t->date('due_date')->nullable();
            $t->timestamps();
        });
        Schema::create('payables', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->foreignId('supplier_id')->constrained();
            $t->foreignId('purchase_id')->unique()->constrained();
            $t->decimal('original_amount', 15, 2);
            $t->decimal('paid_amount', 15, 2)->default(0);
            $t->decimal('remaining_amount', 15, 2);
            $t->string('status');
            $t->date('due_date')->nullable();
            $t->timestamps();
        });
        Schema::create('receivable_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('receivable_id')->constrained();
            $t->date('payment_date');
            $t->decimal('amount', 15, 2);
            $t->string('payment_method');
            $t->text('notes')->nullable();
            $t->foreignId('user_id')->constrained();
            $t->timestamps();
        });
        Schema::create('payable_payments', function (Blueprint $t) {
            $t->id();
            $t->foreignId('payable_id')->constrained();
            $t->date('payment_date');
            $t->decimal('amount', 15, 2);
            $t->string('payment_method');
            $t->text('notes')->nullable();
            $t->foreignId('user_id')->constrained();
            $t->timestamps();
        });
        Schema::create('stock_movements', function (Blueprint $t) {
            $t->id();
            $t->foreignId('store_id')->constrained();
            $t->foreignId('product_id')->constrained();
            $t->string('reference_type');
            $t->unsignedBigInteger('reference_id')->nullable();
            $t->string('movement_type');
            $t->integer('quantity');
            $t->integer('stock_before');
            $t->integer('stock_after');
            $t->text('notes')->nullable();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['stock_movements', 'payable_payments', 'receivable_payments', 'payables', 'receivables', 'purchase_items', 'purchases', 'sale_items', 'sales', 'suppliers', 'customers', 'products', 'categories'] as $table) {
            Schema::dropIfExists($table);
        } Schema::table('users', fn (Blueprint $t) => $t->dropForeign(['store_id']));
        Schema::dropIfExists('stores');
    }
};
