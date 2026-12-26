<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('invoices', function (Blueprint $table): void {
            $table->integer('id_invoice', true);
            $table->string('no_invoice', 30)->unique();
            $table->integer('id_sale')->unique();
            $table->dateTime('tanggal_invoice')->useCurrent();
            $table->date('jatuh_tempo')->nullable();
            $table->decimal('total_tagihan', 12, 2);
            $table->enum('status_pembayaran', ['belum_bayar', 'lunas', 'batal'])->default('lunas');
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('id_sale')
                ->references('id_sale')
                ->on('sales')
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('invoices');
    }
};
