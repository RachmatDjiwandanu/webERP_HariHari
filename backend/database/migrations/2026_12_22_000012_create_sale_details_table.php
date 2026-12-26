<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sale_details', function (Blueprint $table): void {
            $table->integer('id_sale_detail', true);
            $table->integer('id_sale');
            $table->integer('id_item');
            $table->integer('qty');
            $table->decimal('harga_jual', 12, 2);
            $table->decimal('subtotal', 12, 2);

            $table->foreign('id_sale')
                ->references('id_sale')
                ->on('sales')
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
        Schema::dropIfExists('sale_details');
    }
};
