<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('payments_master', function (Blueprint $table) {
            $table->id();

            $table->foreignId('sale_id')
                ->unique()
                ->constrained('sales_master')
                ->restrictOnDelete();

            $table->integer('total_items')->unsigned()->default(0);
            $table->integer('total_price')->unsigned()->default(0);

            $table->decimal('discount_percent', 5, 2)->default(0);
            $table->integer('discount_amount')->unsigned()->default(0);

            $table->integer('grand_total')->unsigned()->default(0);
            $table->integer('amount_paid')->unsigned()->default(0);
            $table->integer('change_amount')->unsigned()->default(0);

            $table->json('denominations')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('payments_master');
    }
};
