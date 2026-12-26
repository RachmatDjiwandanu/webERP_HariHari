<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('sales', function (Blueprint $table): void {
            $table->integer('id_sale', true);
            $table->string('no_transaksi', 30)->unique();
            $table->integer('id_customer')->nullable();
            $table->integer('id_user')->nullable();
            $table->dateTime('tanggal_transaksi')->useCurrent();
            $table->decimal('total_belanja', 12, 2)->default(0);
            $table->integer('id_promotion')->nullable();
            $table->decimal('diskon', 12, 2)->default(0);
            $table->decimal('total_bayar', 12, 2)->default(0);
            $table->enum('metode_pembayaran', ['tunai', 'qris', 'transfer', 'debit'])->default('tunai');
            $table->enum('status', ['lunas', 'pending', 'batal'])->default('lunas');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('id_customer')
                ->references('id_customer')
                ->on('customers')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
            $table->foreign('id_promotion')
                ->references('id_promotion')
                ->on('promotions')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sales');
    }
};
