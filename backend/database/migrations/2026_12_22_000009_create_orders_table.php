<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('orders', function (Blueprint $table): void {
            $table->integer('id_order', true);
            $table->string('no_order', 30)->unique();
            $table->integer('id_supplier');
            $table->integer('id_user')->nullable();
            $table->dateTime('tanggal_order')->useCurrent();
            $table->decimal('total_order', 12, 2)->default(0);
            $table->enum('status', ['pending', 'selesai', 'batal'])->default('pending');
            $table->text('keterangan')->nullable();
            $table->timestamp('created_at')->useCurrent();
            $table->timestamp('updated_at')->useCurrent()->useCurrentOnUpdate();

            $table->foreign('id_supplier')
                ->references('id_supplier')
                ->on('suppliers')
                ->cascadeOnUpdate();
            $table->foreign('id_user')
                ->references('id_user')
                ->on('users')
                ->nullOnDelete()
                ->cascadeOnUpdate();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('orders');
    }
};
