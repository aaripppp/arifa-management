<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->date('order_date');
            $table->string('customer_name');
            $table->string('product_code');
            $table->unsignedInteger('quantity');
            $table->decimal('sale_amount', 15, 2);
            $table->decimal('estimated_profit', 15, 2);
            $table->string('status')->default('pending');
            $table->date('funds_received_date')->nullable();
            $table->text('notes')->nullable();
            $table->index(['order_date', 'status']);
            $table->index('status');
            $table->index('product_code');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
