<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tabel inti sesuai ERD (13 tabel termasuk users).
 * Nilai uang disimpan dalam rupiah bulat (bigInteger), kuantitas dalam decimal agar mendukung kg pecahan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categories', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->timestamps();
        });

        Schema::create('suppliers', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('telepon')->nullable();
            $table->string('alamat')->nullable();
            $table->string('kontak_person')->nullable();
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->string('nama');
            $table->string('telepon')->nullable();
            $table->string('alamat')->nullable();
            $table->string('tipe')->default('eceran'); // eceran | grosir | warung
            $table->boolean('is_member')->default(false);
            $table->unsignedInteger('poin')->default(0);
            $table->unsignedBigInteger('batas_kasbon')->default(0);
            $table->timestamps();
        });

        Schema::create('products', function (Blueprint $table) {
            $table->id();
            $table->foreignId('category_id')->nullable()->constrained()->nullOnDelete();
            $table->string('barcode')->nullable()->unique();
            $table->string('nama');
            $table->string('satuan')->default('pcs'); // satuan dasar: kg, liter, pcs, karung, dus, pouch
            $table->unsignedBigInteger('harga_beli')->default(0);
            $table->unsignedBigInteger('harga_jual')->default(0);
            $table->decimal('stok', 12, 3)->default(0);
            $table->decimal('stok_minimum', 12, 3)->default(0);
            $table->string('lokasi')->nullable(); // contoh: Gudang Utama, Rak Depan
            $table->date('tgl_kedaluwarsa')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
        });

        Schema::create('product_units', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->string('nama_satuan');
            $table->decimal('isi_per_satuan', 12, 3)->default(1); // berapa satuan dasar per satuan ini
            $table->unsignedBigInteger('harga_eceran')->default(0);
            $table->unsignedBigInteger('harga_grosir')->default(0);
            $table->decimal('min_qty_grosir', 12, 3)->default(0);
            $table->timestamps();
        });

        Schema::create('purchases', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('supplier_id')->constrained()->restrictOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('tanggal');
            $table->unsignedBigInteger('total')->default(0);
            $table->unsignedBigInteger('jumlah_dibayar')->default(0);
            $table->date('jatuh_tempo')->nullable();
            $table->string('status')->default('lunas'); // lunas | utang | dipesan
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('purchase_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('purchase_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->decimal('qty', 12, 3);
            $table->unsignedBigInteger('harga_beli');
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->date('tgl_kedaluwarsa')->nullable();
            $table->timestamps();
        });

        Schema::create('sales', function (Blueprint $table) {
            $table->id();
            $table->string('nomor')->unique();
            $table->foreignId('customer_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('tanggal');
            $table->string('tipe_harga')->default('eceran'); // eceran | grosir
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->unsignedBigInteger('diskon')->default(0);
            $table->unsignedBigInteger('total')->default(0);
            $table->string('metode_bayar')->default('tunai'); // tunai | transfer | qris | kasbon
            $table->unsignedBigInteger('jumlah_dibayar')->default(0);
            $table->unsignedBigInteger('kembalian')->default(0);
            $table->date('jatuh_tempo')->nullable();
            $table->string('status')->default('lunas'); // lunas | kasbon
            $table->text('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('sale_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('product_id')->constrained()->restrictOnDelete();
            $table->foreignId('unit_id')->nullable()->constrained('product_units')->nullOnDelete();
            $table->decimal('qty', 12, 3);
            $table->decimal('qty_dasar', 12, 3)->default(0); // qty dikonversi ke satuan dasar
            $table->unsignedBigInteger('harga');
            $table->unsignedBigInteger('harga_beli')->default(0); // HPP saat transaksi, untuk laba rugi
            $table->unsignedBigInteger('subtotal')->default(0);
            $table->timestamps();
        });

        Schema::create('debt_payments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('sale_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->dateTime('tanggal');
            $table->unsignedBigInteger('jumlah');
            $table->string('metode_bayar')->default('tunai');
            $table->string('catatan')->nullable();
            $table->timestamps();
        });

        Schema::create('stock_movements', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('jenis'); // masuk | keluar | penyesuaian
            $table->decimal('qty', 12, 3); // positif = bertambah, negatif = berkurang
            $table->decimal('stok_sebelum', 12, 3)->default(0);
            $table->decimal('stok_sesudah', 12, 3)->default(0);
            $table->nullableMorphs('referensi');
            $table->string('keterangan')->nullable();
            $table->dateTime('tanggal');
            $table->timestamps();
        });

        Schema::create('price_history', function (Blueprint $table) {
            $table->id();
            $table->foreignId('product_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->unsignedBigInteger('harga_lama');
            $table->unsignedBigInteger('harga_baru');
            $table->string('jenis')->default('jual'); // jual | beli
            $table->dateTime('tanggal');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['price_history', 'stock_movements', 'debt_payments', 'sale_items', 'sales', 'purchase_items', 'purchases', 'product_units', 'products', 'customers', 'suppliers', 'categories'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
