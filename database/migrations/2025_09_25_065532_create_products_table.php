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
        Schema::create('products', function (Blueprint $table) {
            $table->id(); // Auto increment
            $table->bigInteger('product_id')->unique(); // Woohoo product ID
            $table->string('name')->nullable();
            $table->string('sku')->nullable();
            $table->string('product_type')->nullable();
            $table->unsignedBigInteger('category_id')->nullable();
            // Image URLs
            $table->string('image_thumbnail')->nullable();
            $table->string('image_mobile')->nullable();
            $table->string('image_base')->nullable();
            $table->string('image_small')->nullable();

            // Store as JSON arrays
            $table->json('stores')->nullable();
            $table->json('websites')->nullable();

            // Total count (optional, can store API response count)
            $table->integer('total_count')->nullable();

            $table->timestamps();
            $table->foreign('category_id')
                ->references('id')
                ->on('woohoo_categories')
                ->onDelete('set null')
                ->onUpdate('cascade');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('products');
    }
};
