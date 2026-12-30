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
        Schema::create('promotions', function (Blueprint $table) {
            $table->increments('id_promotion');
            $table->string('kode_promo', 30)->unique();
            $table->string('nama_promo', 100);
            $table->enum('tipe_diskon', ['persen', 'nominal'])->default('nominal');
            $table->decimal('nilai_diskon', 12, 2);
            $table->decimal('min_belanja', 12, 2)->default(0.00);
            $table->enum('target_pelanggan', ['semua', 'member'])->default('semua');
            $table->date('tanggal_mulai');
            $table->date('tanggal_selesai');
            $table->enum('status', ['aktif', 'nonaktif'])->default('aktif');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('promotions');
    }
};
