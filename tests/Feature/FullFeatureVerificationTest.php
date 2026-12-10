<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FullFeatureVerificationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_products_crud_units_quick_price_and_category(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $category = Category::query()->firstOrFail();

        // Tambah kategori
        $this->actingAs($admin)->post(route('categories.store'), [
            'nama' => 'Bumbu Dapur',
        ])->assertRedirect();
        $this->assertDatabaseHas('categories', ['nama' => 'Bumbu Dapur']);

        // Tambah produk + satuan besar
        $this->actingAs($admin)->post(route('products.store'), [
            'nama' => 'Kecap Manis 600ml',
            'barcode' => '899111222333',
            'category_id' => $category->id,
            'satuan' => 'botol',
            'harga_beli' => 15000,
            'harga_jual' => 18000,
            'stok' => 20,
            'stok_minimum' => 5,
            'unit_nama' => 'Dus (12 Botol)',
            'unit_isi' => 12,
            'unit_harga_eceran' => 210000,
            'unit_harga_grosir' => 204000,
        ])->assertRedirect();

        $product = Product::query()->where('barcode', '899111222333')->firstOrFail();
        $this->assertCount(2, $product->units);

        // Edit produk lengkap + cek price_history tercatat
        $this->actingAs($admin)->put(route('products.update', $product), [
            'nama' => 'Kecap Manis Bango 600ml',
            'barcode' => '899111222333',
            'category_id' => $category->id,
            'satuan' => 'botol',
            'harga_beli' => 15500,
            'harga_jual' => 19000,
            'stok_minimum' => 6,
            'lokasi' => 'Rak Bumbu',
        ])->assertRedirect();

        $this->assertSame('Kecap Manis Bango 600ml', $product->fresh()->nama);
        $this->assertTrue(PriceHistory::query()->where('product_id', $product->id)->where('harga_baru', 19000)->exists());

        // Ubah harga cepat
        $this->actingAs($admin)->patch(route('products.quick-price', $product), [
            'harga_beli' => 16000,
            'harga_jual' => 19500,
        ])->assertRedirect();
        $this->assertSame(19500, $product->fresh()->harga_jual);

        // Tambah & hapus multi-satuan
        $this->actingAs($admin)->post(route('products.units.store', $product), [
            'nama_satuan' => 'Pack (6 Botol)',
            'isi_per_satuan' => 6,
            'harga_eceran' => 112000,
            'harga_grosir' => 108000,
        ])->assertRedirect();

        $newUnit = ProductUnit::query()->where('product_id', $product->id)->where('nama_satuan', 'Pack (6 Botol)')->firstOrFail();
        $this->actingAs($admin)->delete(route('products.units.destroy', $newUnit))->assertRedirect();
        $this->assertDatabaseMissing('product_units', ['id' => $newUnit->id]);
    }

    public function test_stock_opname_adjusts_stock_and_logs_movement(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $product = Product::query()->firstOrFail();
        $targetStok = $product->stok + 3.5;

        $this->actingAs($admin)->post(route('stock-opname.store'), [
            'items' => [
                [
                    'product_id' => $product->id,
                    'stok_fisik' => $targetStok,
                    'keterangan' => 'Selisih hitung fisik gudang',
                ],
            ],
        ])->assertRedirect();

        $this->assertEquals($targetStok, $product->fresh()->stok);
        $this->assertTrue(StockMovement::query()->where('product_id', $product->id)->where('jenis', 'penyesuaian')->exists());
    }

    public function test_suppliers_purchases_debt_payment_and_customers_crud_redeem(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // Tambah & edit supplier
        $this->actingAs($admin)->post(route('suppliers.store'), [
            'nama' => 'PT Sembako Nusantara',
            'telepon' => '081200009999',
            'kontak_person' => 'Pak Rudi',
        ])->assertRedirect();

        $supplier = Supplier::query()->where('nama', 'PT Sembako Nusantara')->firstOrFail();
        $this->actingAs($admin)->put(route('suppliers.update', $supplier), [
            'nama' => 'PT Sembako Nusantara Jaya',
            'telepon' => '081200008888',
            'kontak_person' => 'Pak Rudi',
        ])->assertRedirect();
        $this->assertSame('PT Sembako Nusantara Jaya', $supplier->fresh()->nama);

        // Bayar utang pembelian supplier
        $utangPo = Purchase::query()->where('status', 'utang')->firstOrFail();
        $sisa = $utangPo->sisaUtang();
        $this->actingAs($admin)->post(route('purchases.pay', $utangPo), [
            'jumlah' => $sisa,
        ])->assertRedirect();
        $this->assertSame('lunas', $utangPo->fresh()->status);

        // Tambah, edit, dan tukar poin pelanggan
        $this->actingAs($admin)->post(route('customers.store'), [
            'nama' => 'Warung Pak Tono',
            'telepon' => '085611112222',
            'tipe' => 'warung',
            'batas_kasbon' => 2500000,
        ])->assertRedirect();

        $customer = Customer::query()->where('nama', 'Warung Pak Tono')->firstOrFail();
        $this->actingAs($admin)->put(route('customers.update', $customer), [
            'nama' => 'Warung Pak Tono Baru',
            'telepon' => '085611113333',
            'tipe' => 'grosir',
            'batas_kasbon' => 3000000,
        ])->assertRedirect();
        $this->assertSame('Warung Pak Tono Baru', $customer->fresh()->nama);

        $customerWithPoin = Customer::query()->where('poin', '>=', 200)->firstOrFail();
        $poinAwal = $customerWithPoin->poin;
        $this->actingAs($admin)->post(route('customers.redeem', $customerWithPoin), ['poin' => 100])->assertRedirect();
        $this->assertSame($poinAwal - 100, $customerWithPoin->fresh()->poin);
    }

    public function test_delivery_orders_prefill_pos_reports_and_settings(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // Order pesan antar: buat, update status, & prefill ke POS
        $this->actingAs($admin)->post(route('orders.store'), [
            'nama_pelanggan' => 'Ibu Rina',
            'telepon' => '081355556666',
            'alamat' => 'Jl. Anggrek No. 9',
            'sumber' => 'whatsapp',
            'metode_bayar' => 'cod',
            'total' => 340000,
            'items_text' => 'Beras Ramos 25kg × 1',
        ])->assertRedirect();

        $order = DeliveryOrder::query()->where('nama_pelanggan', 'Ibu Rina')->firstOrFail();
        $this->actingAs($admin)->patch(route('orders.status', $order), [
            'status' => 'disiapkan',
        ])->assertRedirect();
        $this->assertSame('disiapkan', $order->fresh()->status);

        $this->actingAs($admin)->get(route('pos.index', ['order_id' => $order->id]))
            ->assertOk()
            ->assertSee($order->nomor);

        // Pengeluaran operasional & export CSV
        $this->actingAs($admin)->post(route('reports.expense'), [
            'nama' => 'Beli Kertas Struk Thermal',
            'kategori' => 'perlengkapan',
            'jumlah' => 125000,
            'tanggal' => now()->toDateString(),
        ])->assertRedirect();
        $this->assertTrue(Expense::query()->where('nama', 'Beli Kertas Struk Thermal')->exists());

        $this->actingAs($admin)->get(route('reports.export'))->assertOk();

        // Pengaturan toko, tambah & toggle user, backup database
        $this->actingAs($admin)->post(route('settings.store'), [
            'nama_toko' => 'Toko Berkah Jaya Utama',
            'sub_nama' => 'Berkah Jaya',
            'telepon' => '0812-9844-3310',
            'alamat' => 'Jl. Raya Pasar Minggu No. 42B',
            'footer_struk' => 'Terima kasih!',
            'lebar_struk' => '80mm',
            'plafon_kasbon' => 20000000,
            'izinkan_stok_minus' => '1',
            'shift_aktif' => 'Shift Sore',
        ])->assertRedirect();
        $this->assertSame('1', StoreSetting::getValue('izinkan_stok_minus'));

        $this->actingAs($admin)->post(route('settings.users.store'), [
            'name' => 'Dedi Kasir',
            'username' => 'dedi',
            'role' => 'kasir',
            'shift' => 'Shift Malam',
            'pin' => '4444',
            'password' => 'secret123',
        ])->assertRedirect();

        $dedi = User::query()->where('username', 'dedi')->firstOrFail();
        $this->assertTrue($dedi->verifyPin('4444'));
        $this->actingAs($admin)->patch(route('settings.users.toggle', $dedi))->assertRedirect();
        $this->assertFalse($dedi->fresh()->is_active);
    }
}
