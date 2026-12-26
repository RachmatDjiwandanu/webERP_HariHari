<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('stock_mutations', function (Blueprint $table): void {
            $table->integer('id_mutasi', true);
            $table->integer('id_item');
            $table->enum('jenis_mutasi', ['masuk', 'keluar']);
            $table->string('no_referensi', 30);
            $table->integer('stok_awal');
            $table->integer('qty');
            $table->integer('stok_akhir');
            $table->dateTime('tanggal_mutasi')->useCurrent();
            $table->string('keterangan', 255)->nullable();

            $table->foreign('id_item')
                ->references('id_item')
                ->on('items')
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('stock_mutations');
    }
};
