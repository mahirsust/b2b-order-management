<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventory', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained('products')->onDelete('cascade');
            $table->string('warehouse_location')->default('default');
            $table->integer('quantity_available')->default(0);
            $table->integer('quantity_reserved')->default(0);
            $table->integer('quantity_incoming')->default(0);
            $table->integer('low_stock_threshold')->default(10);
            $table->date('last_restocked_at')->nullable();
            $table->timestamps();

            $table->index('product_id');
            $table->unique(['product_id', 'warehouse_location']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventory');
    }
};