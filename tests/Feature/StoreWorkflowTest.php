<?php

namespace Tests\Feature;

use App\Models\Category;
use App\Models\Customer;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Sale;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StoreWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_login_page_renders_and_supports_password_and_pin_login(): void
    {
        $this->get('/login')->assertOk()->assertSee('TokoSembako');

        $kasir = User::query()->where('username', 'kasir')->firstOrFail();
        $this->post('/login', [
            'mode' => 'pin',
            'user_id' => $kasir->id,
            'pin' => '1111',
        ])->assertRedirect(route('pos.index'));

        $this->post('/logout')->assertRedirect(route('login'));

        $this->post('/login', [
            'mode' => 'password',
            'username' => 'admin',
            'password' => 'password',
        ])->assertRedirect(route('dashboard'));
    }

    public function test_role_based_access_control_and_all_screens_render(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $kasir = User::query()->where('username', 'kasir')->firstOrFail();

        $adminRoutes = [
            '/',
            '/kasir',
            '/produk',
            '/stok-opname',
            '/kasbon',
            '/pembelian',
            '/pelanggan',
            '/pesan-antar',
            '/laporan',
            '/pengaturan',
        ];

        foreach ($adminRoutes as $uri) {
            $this->actingAs($admin)->get($uri)->assertOk();
        }

        $this->actingAs($kasir)->get('/kasir')->assertOk();
        $this->actingAs($kasir)->get('/kasbon')->assertOk();
        $this->actingAs($kasir)->get('/pelanggan')->assertOk();
        $this->actingAs($kasir)->get('/pesan-antar')->assertOk();

        $this->actingAs($kasir)->get('/')->assertForbidden();
        $this->actingAs($kasir)->get('/produk')->assertForbidden();
        $this->actingAs($kasir)->get('/laporan')->assertForbidden();
        $this->actingAs($kasir)->get('/pengaturan')->assertForbidden();
    }

    public function test_pos_sale_multi_unit_deducts_stock_and_renders_receipt(): void
    {
        $kasir = User::query()->where('username', 'kasir')->firstOrFail();
        $product = Product::query()->where('nama', 'Beras Ramos Setra 25kg')->firstOrFail();
        $karung = ProductUnit::query()->where('product_id', $product->id)->where('isi_per_satuan', 25)->firstOrFail();
        $stokAwal = $product->stok;

        $response = $this->actingAs($kasir)->postJson(route('pos.store'), [
            'tipe_harga' => 'grosir',
            'metode_bayar' => 'tunai',
            'jumlah_dibayar' => 400000,
            'diskon' => 0,
            'items' => [
                [
                    'product_id' => $product->id,
                    'unit_id' => $karung->id,
                    'qty' => 1,
                ],
            ],
        ]);

        $response->assertOk()->assertJsonPath('sale.total', 340000);
        $this->assertEquals($stokAwal - 25, $product->fresh()->stok);

        $saleId = $response->json('sale.id');
        $this->actingAs($kasir)->get(route('pos.receipt', $saleId))->assertOk()->assertSee('Beras Ramos Setra 25kg');
    }

    public function test_kasbon_creation_and_installment_payment(): void
    {
        $kasir = User::query()->where('username', 'kasir')->firstOrFail();
        $customer = Customer::query()->firstOrFail();
        $product = Product::query()->firstOrFail();

        $res = $this->actingAs($kasir)->postJson(route('pos.store'), [
            'customer_id' => $customer->id,
            'tipe_harga' => 'eceran',
            'metode_bayar' => 'kasbon',
            'jumlah_dibayar' => 0,
            'jatuh_tempo' => now()->addDays(7)->toDateString(),
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 2,
                    'harga' => 15000,
                ],
            ],
        ])->assertOk();

        $sale = Sale::query()->findOrFail($res->json('sale.id'));
        $this->assertSame(Sale::STATUS_KASBON, $sale->status);
        $this->assertSame(30000, $sale->sisaTagihan());

        $this->actingAs($kasir)->post(route('kasbon.pay', $sale), [
            'jumlah' => 10000,
            'metode_bayar' => 'tunai',
        ])->assertRedirect();

        $sale->refresh();
        $this->assertSame(Sale::STATUS_KASBON, $sale->status);
        $this->assertSame(20000, $sale->sisaTagihan());

        $this->actingAs($kasir)->post(route('kasbon.pay', $sale), [
            'jumlah' => 20000,
            'metode_bayar' => 'qris',
        ])->assertRedirect();

        $sale->refresh();
        $this->assertSame(Sale::STATUS_LUNAS, $sale->status);
        $this->assertSame(0, $sale->sisaTagihan());
    }

    public function test_supplier_purchase_increases_stock(): void
    {
        $admin = User::query()->where('username', 'admin')->firstOrFail();
        $supplier = Supplier::query()->firstOrFail();
        $product = Product::query()->where('category_id', Category::query()->first()->id)->firstOrFail();
        $stokAwal = $product->stok;

        $this->actingAs($admin)->post(route('purchases.store'), [
            'supplier_id' => $supplier->id,
            'jumlah_dibayar' => 124000,
            'items' => [
                [
                    'product_id' => $product->id,
                    'qty' => 10,
                    'harga_beli' => 12400,
                ],
            ],
        ])->assertRedirect();

        $this->assertEquals($stokAwal + 10, $product->fresh()->stok);
    }

    public function test_security_hashed_pin_stock_guard_supervisor_discount_void_catalog_and_shift(): void
    {
        $kasir = User::query()->where('username', 'kasir')->firstOrFail();
        $admin = User::query()->where('username', 'admin')->firstOrFail();

        // 1. PIN tersimpan dalam bentuk hash, bukan plain-text
        $this->assertNotSame('1111', $kasir->pin);
        $this->assertTrue($kasir->verifyPin('1111'));

        // 2. Blokir stok minus
        $product = Product::query()->where('nama', 'Minyak Goreng Kita 1L Pouch')->firstOrFail();
        $this->actingAs($kasir)->postJson(route('pos.store'), [
            'tipe_harga' => 'eceran',
            'metode_bayar' => 'tunai',
            'jumlah_dibayar' => 9999999,
            'items' => [['product_id' => $product->id, 'qty' => 999]],
        ])->assertStatus(422);

        // 3. Diskon > 5% oleh kasir wajib PIN Supervisor
        $this->actingAs($kasir)->postJson(route('pos.store'), [
            'tipe_harga' => 'eceran',
            'metode_bayar' => 'tunai',
            'diskon' => 5000,
            'jumlah_dibayar' => 50000,
            'items' => [['product_id' => $product->id, 'qty' => 2, 'harga' => 16000]],
        ])->assertStatus(422)->assertJsonValidationErrors('supervisor_pin');

        $stokSebelum = $product->fresh()->stok;
        $res = $this->actingAs($kasir)->postJson(route('pos.store'), [
            'tipe_harga' => 'eceran',
            'metode_bayar' => 'tunai',
            'diskon' => 5000,
            'supervisor_pin' => '1234',
            'jumlah_dibayar' => 50000,
            'items' => [['product_id' => $product->id, 'qty' => 2, 'harga' => 16000]],
        ])->assertOk();

        $this->assertEquals($stokSebelum - 2, $product->fresh()->stok);

        // 4. Void transaksi mengembalikan stok
        $saleId = $res->json('sale.id');
        $this->actingAs($kasir)->post(route('pos.void', $saleId), [
            'reason' => 'Salah input',
            'supervisor_pin' => '1234',
        ])->assertRedirect();

        $this->assertSame(Sale::STATUS_VOID, Sale::query()->findOrFail($saleId)->status);
        $this->assertEquals($stokSebelum, $product->fresh()->stok);

        // 5. Katalog publik & Laporan Tutup Shift
        $this->get('/katalog')->assertOk()->assertSee('Katalog Pesan Antar');
        $this->post('/katalog', [
            'nama_pelanggan' => 'Ibu Ani',
            'telepon' => '081200001111',
            'alamat' => 'Blok C2 No 5',
            'metode_bayar' => 'cod',
            'items_text' => 'Beras Ramos 25kg × 1',
            'total' => 340000,
        ])->assertRedirect();

        $this->actingAs($admin)->get('/laporan/shift')->assertOk()->assertSee('Laporan Tutup Shift Kasir');
    }
}
