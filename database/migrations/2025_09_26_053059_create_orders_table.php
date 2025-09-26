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
        Schema::create('orders', function (Blueprint $table) {
            $table->id();
            $table->string('order_id')->unique();      // Woohoo orderId
            $table->string('status');                  // e.g., PROCESSING, COMPLETE
            $table->string('status_label')->nullable();
            $table->string('ordered_by')->nullable();  // e.g., Self
            $table->integer('total_qty_ordered')->nullable();
            $table->string('ref_no')->nullable();      // PhonePe/Client ref
            $table->string('po_number')->nullable();
            $table->decimal('sub_total', 12, 2)->nullable();
            $table->decimal('grand_total', 12, 2)->nullable();
            $table->json('currency')->nullable();      // JSON: code, numericCode, symbol
            $table->json('products')->nullable();      // JSON array of products
            $table->string('created_by')->nullable();
            $table->string('order_type')->nullable();
            $table->boolean('full_filled_by_seller')->default(false);
            $table->decimal('discount', 12, 2)->default(0);
            $table->decimal('conversion_rate', 12, 4)->default(1);
            $table->decimal('convenience_charge', 12, 2)->default(0);
            $table->decimal('base_grand_total', 12, 2)->nullable();
            $table->decimal('base_sub_total', 12, 2)->nullable();
            $table->json('base_currency')->nullable(); // JSON: code, numericCode, symbol
            $table->json('biz_approve')->nullable();   // JSON object
            $table->json('corporate_discount')->nullable(); // JSON object
            $table->json('extension_params')->nullable();   // JSON array
            $table->string('order_mode')->nullable();   // e.g., GIFT
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
