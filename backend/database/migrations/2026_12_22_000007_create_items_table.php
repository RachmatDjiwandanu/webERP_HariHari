<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items', function (Blueprint $table): void {
            $table->integer('id_item', true);
            $table->string('kode_barcode', 50)->unique();
            $table->string('nama_item', 150);
            $table->integer('id_kategori');
            $table->integer('id_supplier');
            $table->string('satuan', 20);
            $table->decimal('harga_beli', 12, 2)->default(0);
            $table->decimal('harga_jual', 12, 2)->default(0);
            $table->integer('stok_awal')->default(0);
            $table->integer('stok_sekarang')->default(0);
            $table->integer('stok_minimum')->default(5);
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('id_kategori')
                ->references('id_kategori')
                ->on('categories')
                ->cascadeOnUpdate();
            $table->foreign('id_supplier')
                ->references('id_supplier')
                ->on('suppliers')
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items');
    }
};
