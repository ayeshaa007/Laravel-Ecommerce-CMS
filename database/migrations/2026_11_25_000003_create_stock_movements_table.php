<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            // Stock history is permanent: a product cannot be hard-deleted
            // while movements reference it.
            $table->foreignId('product_id')->constrained('products')->restrictOnDelete();
            // signed delta: +restock / -consumed
            $table->integer('quantity_delta');
            $table->integer('quantity_after'); // snapshot for reconciliation
            $table->string('reason', 64)->index(); // restock|order_placed|order_cancelled|manual_adjustment|reservation|reservation_released
            $table->text('note')->nullable();
            $table->nullableMorphs('reference'); // order / cart that caused it
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete(); // actor
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_movements');
    }
};
