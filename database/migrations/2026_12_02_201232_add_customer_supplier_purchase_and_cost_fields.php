<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Data pelanggan
        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        // Data supplier
        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('name', 150);
            $table->string('phone', 30)->nullable();
            $table->text('address')->nullable();
            $table->timestamps();
        });

        // Tambahan HPP produk
        Schema::table('products', function (Blueprint $table) {
            $table->unsignedInteger('cost_price')->default(0)->after('price');
        });

        // Hubungkan transaksi penjualan dengan pelanggan
        Schema::table('sales_master', function (Blueprint $table) {
            $table->foreignId('customer_id')
                ->nullable()
                ->after('cashier_id')
                ->constrained('customers')
                ->nullOnDelete();
        });

        // Simpan HPP saat transaksi agar laba historis tetap akurat
        Schema::table('sales_details', function (Blueprint $table) {
            $table->unsignedInteger('cost_price')->default(0)->after('unit_price');
        });

        // Master pembelian
        Schema::create('purchases', function (Blueprint $table) {
            $table->id();

            $table->string('invoice_number', 30)->unique();

            $table->foreignId('supplier_id')
                ->constrained('suppliers')
                ->restrictOnDelete();

            $table->foreignId('user_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('purchase_date');
            $table->unsignedInteger('total_items')->default(0);
            $table->unsignedInteger('total_price')->default(0);
            $table->timestamps();
        });

        // Detail pembelian
        Schema::create('purchase_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_id')
                ->constrained('purchases')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity');
            $table->unsignedInteger('unit_cost');
            $table->unsignedInteger('subtotal');

            $table->timestamps();

            $table->index(['purchase_id', 'product_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_details');
        Schema::dropIfExists('purchases');

        Schema::table('sales_details', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });

        Schema::table('sales_master', function (Blueprint $table) {
            $table->dropForeign(['customer_id']);
            $table->dropColumn('customer_id');
        });

        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn('cost_price');
        });

        Schema::dropIfExists('suppliers');
        Schema::dropIfExists('customers');
    }
};
