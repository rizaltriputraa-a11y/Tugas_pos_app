<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')
                ->constrained('sales_master')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->integer('quantity')->unsigned();
            $table->integer('unit_price')->unsigned();
            $table->integer('subtotal')->unsigned();

            $table->string('status_edit', 1)->nullable();
            $table->string('status_hapus', 1)->nullable();

            $table->timestamps();

            $table->index(['sale_id', 'status_hapus']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_details');
    }
};
