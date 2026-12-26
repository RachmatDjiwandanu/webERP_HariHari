<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('order_details', function (Blueprint $table): void {
            $table->integer('id_order_detail', true);
            $table->integer('id_order');
            $table->integer('id_item');
            $table->integer('qty');
            $table->decimal('harga_beli', 12, 2);
            $table->decimal('subtotal', 12, 2);

            $table->foreign('id_order')
                ->references('id_order')
                ->on('orders')
                ->cascadeOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_item')
                ->references('id_item')
                ->on('items')
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('order_details');
    }
};
