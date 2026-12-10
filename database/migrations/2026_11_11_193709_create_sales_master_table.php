<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales_master', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 30)->nullable()->unique();

            $table->foreignId('cashier_id')
                ->constrained('users')
                ->restrictOnDelete();

            $table->date('transaction_date');

            $table->string('status_edit', 1)->nullable();
            $table->string('status_hapus', 1)->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales_master');
    }
};
