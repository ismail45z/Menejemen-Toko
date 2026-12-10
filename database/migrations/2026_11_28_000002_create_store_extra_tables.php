<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel pendukung untuk fitur tahap lanjut sesuai desain Figma:
 * pengeluaran operasional, pesan antar (WA/katalog), dan pengaturan toko.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('expenses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama');
            $table->string('kategori')->default('operasional'); // gaji | listrik | sewa | perlengkapan | operasional
            $table->unsignedBigInteger('jumlah');
            $table->date('tanggal');
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('delivery_orders', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->string('nama_pelanggan');
            $table->string('telepon')->nullable();
            $table->string('alamat');
            $table->string('jarak')->nullable();
            $table->string('sumber')->default('whatsapp'); // whatsapp | katalog_web
            $table->string('metode_bayar')->default('cod'); // cod | qris | transfer | kasbon
            $table->string('status')->default('konfirmasi'); // konfirmasi | disiapkan | diantar | selesai | batal
            $table->string('kurir')->nullable();
            $table->unsignedBigInteger('total')->default(0);
            $table->json('items_json')->nullable();
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('store_settings', function (Blueprint $table) {
            $table->id();
            $table->string('key')->unique();
            $table->text('value')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('store_settings');
        Schema::dropIfExists('delivery_orders');
        Schema::dropIfExists('expenses');
    }
};
