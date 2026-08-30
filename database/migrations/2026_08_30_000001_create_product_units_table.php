<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->unsignedInteger('conversion_factor');
            $table->string('barcode')->nullable()->unique();
            $table->decimal('purchase_price', 15, 2)->nullable();
            $table->decimal('selling_price', 15, 2)->nullable();
            $table->timestamps();
            $table->unique(['product_id', 'name']);
        });

        Schema::table('purchase_items', function (Blueprint $table) {
            $table->foreignId('product_unit_id')->nullable()->after('product_id')->constrained()->nullOnDelete();
            $table->string('unit_name')->nullable()->after('quantity');
            $table->unsignedInteger('conversion_factor')->default(1)->after('unit_name');
            $table->unsignedInteger('base_quantity')->nullable()->after('conversion_factor');
        });
    }

    public function down(): void
    {
        Schema::table('purchase_items', function (Blueprint $table) {
            $table->dropConstrainedForeignId('product_unit_id');
            $table->dropColumn(['unit_name', 'conversion_factor', 'base_quantity']);
        });
        Schema::dropIfExists('product_units');
    }
};
