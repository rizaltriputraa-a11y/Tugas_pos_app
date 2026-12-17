<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('purchase_return_details', function (Blueprint $table) {
            $table->id();

            $table->foreignId('purchase_return_id')
                ->constrained('purchase_returns')
                ->cascadeOnDelete();

            $table->foreignId('purchase_detail_id')
                ->constrained('purchase_details')
                ->restrictOnDelete();

            $table->foreignId('product_id')
                ->constrained('products')
                ->restrictOnDelete();

            $table->unsignedInteger('quantity');

            $table->string('reason', 50);

            $table->text('note')->nullable();

            $table->timestamps();

            $table->index(['purchase_detail_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('purchase_return_details');
    }
};
