<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Customer;
use App\Models\DebtPayment;
use App\Models\DeliveryOrder;
use App\Models\Expense;
use App\Models\PriceHistory;
use App\Models\Product;
use App\Models\ProductUnit;
use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Models\Sale;
use App\Models\SaleItem;
use App\Models\StockMovement;
use App\Models\StoreSetting;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        // 1. Users (Admin & Kasir sesuai Figma)
        $admin = User::create([
            'name' => 'H. Ahmad Fauzi',
            'username' => 'admin',
            'role' => User::ROLE_ADMIN,
            'shift' => 'Penuh (24 Jam)',
            'pin' => '1234',
            'telepon' => '0812-9844-3310',
            'email' => 'ahmad.fauzi@berkahjaya.id',
            'password' => Hash::make('password'),
            'is_active' => true,
            'last_login_at' => now()->subMinutes(12),
        ]);

        $kasir1 = User::create([
            'name' => 'Agung Prasetyo',
            'username' => 'kasir',
            'role' => User::ROLE_KASIR,
            'shift' => 'Shift Pagi (07-15)',
            'pin' => '1111',
            'telepon' => '0857-1122-8090',
            'email' => 'agung.kasir1@berkahjaya.id',
            'password' => Hash::make('password'),
            'is_active' => true,
            'last_login_at' => now()->subHours(2),
        ]);

        $kasir2 = User::create([
            'name' => 'Siti Rahmawati',
            'username' => 'siti',
            'role' => User::ROLE_KASIR,
            'shift' => 'Shift Siang (15-22)',
            'pin' => '2222',
            'telepon' => '0813-8877-4421',
            'email' => 'siti.kasir2@berkahjaya.id',
            'password' => Hash::make('password'),
            'is_active' => true,
            'last_login_at' => now()->subDay(),
        ]);

        User::create([
            'name' => 'Budi Santoso',
            'username' => 'gudang',
            'role' => User::ROLE_ADMIN,
            'shift' => 'Shift Fleksibel',
            'pin' => '3333',
            'telepon' => '0896-4455-6677',
            'email' => 'budi.gudang@berkahjaya.id',
            'password' => Hash::make('password'),
            'is_active' => true,
        ]);

        // 2. Store Settings
        $settings = [
            'nama_toko' => 'Toko Berkah Jaya Sembako',
            'sub_nama' => 'Berkah Jaya Sembako',
            'telepon' => '0812-9844-3310 / 021-8785432',
            'alamat' => 'Jl. Raya Pasar Minggu No. 42B, Jakarta Selatan (Samping Agen Telur)',
            'footer_struk' => 'Terima Kasih Atas Kunjungan Anda! Barang sembako yang sudah dibeli dapat ditukar 1x24 jam bila cacat/rusak membawa nota ini.',
            'lebar_struk' => '58mm',
            'plafon_kasbon' => '15000000',
            'izinkan_stok_minus' => '0',
            'shift_aktif' => 'Shift Pagi',
        ];
        foreach ($settings as $key => $value) {
            StoreSetting::setValue($key, $value);
        }

        // 3. Categories
        $cats = [];
        foreach (['Beras & Biji-bijian', 'Minyak & Lemak', 'Gula & Pemanis', 'Tepung & Bahan Roti', 'Mie & Instan', 'Unggas & Telur', 'Minuman & Galon'] as $nama) {
            $cats[$nama] = Category::create(['nama' => $nama]);
        }

        // 4. Suppliers
        $supPangan = Supplier::create(['nama' => 'CV Pangan Makmur Utama', 'telepon' => '0811-2233-4455', 'alamat' => 'Pasar Induk Cipinang Blok B', 'kontak_person' => 'Pak Hendro']);
        $supMinyak = Supplier::create(['nama' => 'PT Sumber Minyak Sejahtera', 'telepon' => '0812-3344-5566', 'alamat' => 'Kawasan Industri Pulogadung', 'kontak_person' => 'Bu Ratna']);
        $supTelur = Supplier::create(['nama' => 'Agen Telur & Ternak Berkah', 'telepon' => '0813-4455-6677', 'alamat' => 'Jl. Raya Bogor KM 24', 'kontak_person' => 'Pak Joko']);
        $supMie = Supplier::create(['nama' => 'Distributor Indofood Jaya', 'telepon' => '0815-5566-7788', 'alamat' => 'Gudang Cakung Timur', 'kontak_person' => 'Mas Arif']);
        $supTepung = Supplier::create(['nama' => 'UD Tepung & Bahan Kue', 'telepon' => '0817-6677-8899', 'alamat' => 'Pasar Kramat Jati', 'kontak_person' => 'Koh Acun']);

        // 5. Products + Multi-Units
        $pBerasRamos = Product::create([
            'category_id' => $cats['Beras & Biji-bijian']->id,
            'barcode' => '899123450012',
            'nama' => 'Beras Ramos Setra 25kg',
            'satuan' => 'kg',
            'harga_beli' => 12400,
            'harga_jual' => 14500,
            'stok' => 75, // 3 karung (menipis!)
            'stok_minimum' => 250, // 10 karung
            'lokasi' => 'Gudang Utama',
        ]);
        $uBerasKg = ProductUnit::create(['product_id' => $pBerasRamos->id, 'nama_satuan' => 'Kg (Eceran)', 'isi_per_satuan' => 1, 'harga_eceran' => 14500, 'harga_grosir' => 14000, 'min_qty_grosir' => 10]);
        $uBerasKarung = ProductUnit::create(['product_id' => $pBerasRamos->id, 'nama_satuan' => 'Karung (25kg)', 'isi_per_satuan' => 25, 'harga_eceran' => 345000, 'harga_grosir' => 340000, 'min_qty_grosir' => 2]);

        $pBerasRojo = Product::create([
            'category_id' => $cats['Beras & Biji-bijian']->id,
            'barcode' => '899123450099',
            'nama' => 'Beras Rojo Lele Super 25kg',
            'satuan' => 'kg',
            'harga_beli' => 12200,
            'harga_jual' => 14500,
            'stok' => 450,
            'stok_minimum' => 125,
            'lokasi' => 'Gudang Utama',
        ]);
        $uRojoKarung = ProductUnit::create(['product_id' => $pBerasRojo->id, 'nama_satuan' => 'Karung (25kg)', 'isi_per_satuan' => 25, 'harga_eceran' => 345000, 'harga_grosir' => 340000, 'min_qty_grosir' => 2]);
        ProductUnit::create(['product_id' => $pBerasRojo->id, 'nama_satuan' => 'Kg (Eceran)', 'isi_per_satuan' => 1, 'harga_eceran' => 14500, 'harga_grosir' => 14000, 'min_qty_grosir' => 10]);

        $pMinyakKita = Product::create([
            'category_id' => $cats['Minyak & Lemak']->id,
            'barcode' => '899886620011',
            'nama' => 'Minyak Goreng Kita 1L Pouch',
            'satuan' => 'pouch',
            'harga_beli' => 14200,
            'harga_jual' => 16000,
            'stok' => 8,
            'stok_minimum' => 24,
            'lokasi' => 'Rak Depan',
            'tgl_kedaluwarsa' => now()->addMonths(11)->toDateString(),
        ]);
        $uMinyakKitaPch = ProductUnit::create(['product_id' => $pMinyakKita->id, 'nama_satuan' => 'Pouch (1L)', 'isi_per_satuan' => 1, 'harga_eceran' => 16000, 'harga_grosir' => 15500, 'min_qty_grosir' => 6]);
        ProductUnit::create(['product_id' => $pMinyakKita->id, 'nama_satuan' => 'Dus (12 Pouch)', 'isi_per_satuan' => 12, 'harga_eceran' => 186000, 'harga_grosir' => 182000, 'min_qty_grosir' => 2]);

        $pBimoli = Product::create([
            'category_id' => $cats['Minyak & Lemak']->id,
            'barcode' => '899886620021',
            'nama' => 'Minyak Goreng Bimoli 2L',
            'satuan' => 'pouch',
            'harga_beli' => 33000,
            'harga_jual' => 37500,
            'stok' => 54,
            'stok_minimum' => 12,
            'lokasi' => 'Rak Depan',
            'tgl_kedaluwarsa' => now()->addMonths(10)->toDateString(),
        ]);
        $uBimoliPch = ProductUnit::create(['product_id' => $pBimoli->id, 'nama_satuan' => 'Pouch (2L)', 'isi_per_satuan' => 1, 'harga_eceran' => 37500, 'harga_grosir' => 36000, 'min_qty_grosir' => 6]);
        ProductUnit::create(['product_id' => $pBimoli->id, 'nama_satuan' => 'Dus (6 Pouch)', 'isi_per_satuan' => 6, 'harga_eceran' => 222000, 'harga_grosir' => 213000, 'min_qty_grosir' => 2]);

        $pGula = Product::create([
            'category_id' => $cats['Gula & Pemanis']->id,
            'barcode' => '899277510103',
            'nama' => 'Gula Pasir Gulaku Kuning 1kg',
            'satuan' => 'pcs',
            'harga_beli' => 15600,
            'harga_jual' => 18000,
            'stok' => 12,
            'stok_minimum' => 30,
            'lokasi' => 'Rak Tengah',
            'tgl_kedaluwarsa' => now()->addMonths(14)->toDateString(),
        ]);
        $uGulaPcs = ProductUnit::create(['product_id' => $pGula->id, 'nama_satuan' => 'Pcs (1kg)', 'isi_per_satuan' => 1, 'harga_eceran' => 18000, 'harga_grosir' => 17200, 'min_qty_grosir' => 10]);
        ProductUnit::create(['product_id' => $pGula->id, 'nama_satuan' => 'Karung (50 Pcs)', 'isi_per_satuan' => 50, 'harga_eceran' => 860000, 'harga_grosir' => 840000, 'min_qty_grosir' => 1]);

        $pTepung = Product::create([
            'category_id' => $cats['Tepung & Bahan Roti']->id,
            'barcode' => '899277510205',
            'nama' => 'Tepung Segitiga Biru 1kg',
            'satuan' => 'pcs',
            'harga_beli' => 11200,
            'harga_jual' => 13500,
            'stok' => 9,
            'stok_minimum' => 20,
            'lokasi' => 'Rak Bahan Roti',
            'tgl_kedaluwarsa' => now()->addMonths(6)->toDateString(),
        ]);
        ProductUnit::create(['product_id' => $pTepung->id, 'nama_satuan' => 'Pcs (1kg)', 'isi_per_satuan' => 1, 'harga_eceran' => 13500, 'harga_grosir' => 12800, 'min_qty_grosir' => 12]);

        $pTelur = Product::create([
            'category_id' => $cats['Unggas & Telur']->id,
            'barcode' => '899000100007',
            'nama' => 'Telur Ayam Ras Segar Curah',
            'satuan' => 'kg',
            'harga_beli' => 25500,
            'harga_jual' => 29000,
            'stok' => 14,
            'stok_minimum' => 40,
            'lokasi' => 'Peti Kayu',
            'tgl_kedaluwarsa' => now()->addDays(12)->toDateString(),
        ]);
        $uTelurKg = ProductUnit::create(['product_id' => $pTelur->id, 'nama_satuan' => 'Kg (Timbang)', 'isi_per_satuan' => 1, 'harga_eceran' => 29000, 'harga_grosir' => 27500, 'min_qty_grosir' => 10]);
        ProductUnit::create(['product_id' => $pTelur->id, 'nama_satuan' => 'Peti (15kg)', 'isi_per_satuan' => 15, 'harga_eceran' => 420000, 'harga_grosir' => 412500, 'min_qty_grosir' => 1]);

        $pIndomie = Product::create([
            'category_id' => $cats['Mie & Instan']->id,
            'barcode' => '899883838210',
            'nama' => 'Indomie Goreng Spesial',
            'satuan' => 'pcs',
            'harga_beli' => 2700,
            'harga_jual' => 3200,
            'stok' => 480,
            'stok_minimum' => 200,
            'lokasi' => 'Gudang Belakang',
            'tgl_kedaluwarsa' => now()->addDays(22)->toDateString(),
        ]);
        $uIndomieDus = ProductUnit::create(['product_id' => $pIndomie->id, 'nama_satuan' => 'Dus (40 Bks)', 'isi_per_satuan' => 40, 'harga_eceran' => 118000, 'harga_grosir' => 112000, 'min_qty_grosir' => 3]);
        ProductUnit::create(['product_id' => $pIndomie->id, 'nama_satuan' => 'Bks (Eceran)', 'isi_per_satuan' => 1, 'harga_eceran' => 3200, 'harga_grosir' => 3000, 'min_qty_grosir' => 10]);

        $pGalon = Product::create([
            'category_id' => $cats['Minuman & Galon']->id,
            'barcode' => '899277599001',
            'nama' => 'Aqua Galon 19L (Isi Ulang)',
            'satuan' => 'galon',
            'harga_beli' => 17500,
            'harga_jual' => 21000,
            'stok' => 38,
            'stok_minimum' => 15,
            'lokasi' => 'Teras Depan',
        ]);
        ProductUnit::create(['product_id' => $pGalon->id, 'nama_satuan' => 'Galon (Isi Ulang)', 'isi_per_satuan' => 1, 'harga_eceran' => 21000, 'harga_grosir' => 20000, 'min_qty_grosir' => 5]);

        // 6. Customers
        $cBuJoko = Customer::create(['nama' => 'Warung Makan Bu Joko', 'telepon' => '0812-3456-7890', 'alamat' => 'Jl. Mawar No 12 (Depan Masjid)', 'tipe' => 'warung', 'is_member' => true, 'poin' => 3420, 'batas_kasbon' => 5000000]);
        $cBuEndang = Customer::create(['nama' => 'Bu RT Endang (Blok B4)', 'telepon' => '0856-9876-5432', 'alamat' => 'Blok B4 No. 12, Perum Graha Asri', 'tipe' => 'eceran', 'is_member' => true, 'poin' => 2180, 'batas_kasbon' => 1500000]);
        $cPakSlamet = Customer::create(['nama' => 'Pak Slamet (Bengkel Motor)', 'telepon' => '0878-1122-3344', 'alamat' => 'Gang Masjid No 4', 'tipe' => 'eceran', 'is_member' => true, 'poin' => 480, 'batas_kasbon' => 500000]);
        $cBuMaryam = Customer::create(['nama' => 'Bu Hajjah Maryam', 'telepon' => '0811-9988-7766', 'alamat' => 'RT 01 / RW 03', 'tipe' => 'grosir', 'is_member' => true, 'poin' => 4150, 'batas_kasbon' => 7500000]);
        $cMasDanang = Customer::create(['nama' => 'Mas Danang - Katering', 'telepon' => '0813-2233-4455', 'alamat' => 'Dapur Barokah Jl. Melati', 'tipe' => 'grosir', 'is_member' => true, 'poin' => 1640, 'batas_kasbon' => 3000000]);
        $cPakBudi = Customer::create(['nama' => 'Warung Kopi Pak Budi', 'telepon' => '0821-5566-7788', 'alamat' => 'Simpang Tiga Pasar', 'tipe' => 'warung', 'is_member' => true, 'poin' => 1290, 'batas_kasbon' => 2000000]);

        // 7. Purchases (termasuk utang dagang supplier)
        $po1 = Purchase::create([
            'nomor' => 'PO-20261128-01',
            'supplier_id' => $supPangan->id,
            'user_id' => $admin->id,
            'tanggal' => now()->subDays(2),
            'total' => 14300000,
            'jumlah_dibayar' => 5000000,
            'jatuh_tempo' => now()->addDays(12)->toDateString(),
            'status' => 'utang',
            'catatan' => 'Tempo 14 Hari - Beras & Gula',
        ]);
        PurchaseItem::create(['purchase_id' => $po1->id, 'product_id' => $pBerasRojo->id, 'qty' => 500, 'harga_beli' => 12200, 'subtotal' => 6100000]);
        PurchaseItem::create(['purchase_id' => $po1->id, 'product_id' => $pGula->id, 'qty' => 500, 'harga_beli' => 15600, 'subtotal' => 7800000]);

        $po2 = Purchase::create([
            'nomor' => 'PO-20261126-04',
            'supplier_id' => $supMinyak->id,
            'user_id' => $admin->id,
            'tanggal' => now()->subDays(4),
            'total' => 9850000,
            'jumlah_dibayar' => 9850000,
            'status' => 'lunas',
            'catatan' => 'Transfer BCA',
        ]);
        PurchaseItem::create(['purchase_id' => $po2->id, 'product_id' => $pBimoli->id, 'qty' => 90, 'harga_beli' => 33000, 'subtotal' => 2970000]);
        PurchaseItem::create(['purchase_id' => $po2->id, 'product_id' => $pMinyakKita->id, 'qty' => 240, 'harga_beli' => 14200, 'subtotal' => 3408000]);

        $po3 = Purchase::create([
            'nomor' => 'PO-20261122-02',
            'supplier_id' => $supTelur->id,
            'user_id' => $admin->id,
            'tanggal' => now()->subDays(6),
            'total' => 4680000,
            'jumlah_dibayar' => 0,
            'jatuh_tempo' => now()->toDateString(),
            'status' => 'utang',
            'catatan' => 'Jatuh Tempo Hari Ini - 12 Krat Telur',
        ]);
        PurchaseItem::create(['purchase_id' => $po3->id, 'product_id' => $pTelur->id, 'qty' => 180, 'harga_beli' => 25500, 'subtotal' => 4590000, 'tgl_kedaluwarsa' => now()->addDays(12)->toDateString()]);

        $po4 = Purchase::create([
            'nomor' => 'PO-20261118-03',
            'supplier_id' => $supTepung->id,
            'user_id' => $admin->id,
            'tanggal' => now()->subDays(10),
            'total' => 3150000,
            'jumlah_dibayar' => 0,
            'jatuh_tempo' => now()->subDay()->toDateString(),
            'status' => 'utang',
            'catatan' => 'Telat 1 Hari - Tepung & Bahan Kue',
        ]);
        PurchaseItem::create(['purchase_id' => $po4->id, 'product_id' => $pTepung->id, 'qty' => 250, 'harga_beli' => 11200, 'subtotal' => 2800000]);

        // 8. Historical Sales (7 hari terakhir: Eceran + Grosir + Kasbon)
        $seedSales = [
            // Kasbon Kritis (Telat 2 Hari) - Warung Bu Joko
            ['daysAgo' => 5, 'customer' => $cBuJoko, 'tipe' => 'grosir', 'metode' => 'kasbon', 'dibayar' => 500000, 'tempoDays' => -2, 'items' => [[$pBerasRamos, $uBerasKarung, 5, 340000]]],
            // Kasbon Hari Ini - Bu RT Endang
            ['daysAgo' => 3, 'customer' => $cBuEndang, 'tipe' => 'eceran', 'metode' => 'kasbon', 'dibayar' => 0, 'tempoDays' => 0, 'items' => [[$pBerasRamos, $uBerasKg, 10, 14500], [$pBimoli, $uBimoliPch, 4, 37500], [$pTelur, $uTelurKg, 5, 29000]]],
            // Kasbon Besok - Pak Slamet
            ['daysAgo' => 2, 'customer' => $cPakSlamet, 'tipe' => 'eceran', 'metode' => 'kasbon', 'dibayar' => 0, 'tempoDays' => 1, 'items' => [[$pGula, $uGulaPcs, 10, 18000], [$pMinyakKita, $uMinyakKitaPch, 9, 16000]]],
            // Kasbon Lancar - Mas Danang
            ['daysAgo' => 1, 'customer' => $cMasDanang, 'tipe' => 'grosir', 'metode' => 'kasbon', 'dibayar' => 0, 'tempoDays' => 6, 'items' => [[$pBerasRojo, $uRojoKarung, 3, 340000], [$pTelur, $uTelurKg, 17, 28000]]],
            // Penjualan Lunas Hari Ini (Grosir + Eceran)
            ['daysAgo' => 0, 'customer' => $cBuMaryam, 'tipe' => 'grosir', 'metode' => 'transfer', 'dibayar' => 4520000, 'tempoDays' => null, 'items' => [[$pBerasRojo, $uRojoKarung, 10, 340000], [$pIndomie, $uIndomieDus, 10, 112000]]],
            ['daysAgo' => 0, 'customer' => $cPakBudi, 'tipe' => 'grosir', 'metode' => 'qris', 'dibayar' => 1800000, 'tempoDays' => null, 'items' => [[$pBimoli, $uBimoliPch, 48, 37500]]],
            ['daysAgo' => 0, 'customer' => null, 'tipe' => 'eceran', 'metode' => 'tunai', 'dibayar' => 1980000, 'tempoDays' => null, 'items' => [[$pGula, $uGulaPcs, 60, 18000], [$pTelur, $uTelurKg, 31, 29000]]],
            ['daysAgo' => 0, 'customer' => null, 'tipe' => 'eceran', 'metode' => 'tunai', 'dibayar' => 1030000, 'tempoDays' => null, 'items' => [[$pBerasRamos, $uBerasKarung, 2, 340000], [$pBimoli, $uBimoliPch, 6, 37500], [$pMinyakKita, $uMinyakKitaPch, 8, 16000]]],
            // Penjualan 1-6 hari lalu untuk grafik mingguan
            ['daysAgo' => 1, 'customer' => $cBuMaryam, 'tipe' => 'grosir', 'metode' => 'transfer', 'dibayar' => 5440000, 'tempoDays' => null, 'items' => [[$pBerasRojo, $uRojoKarung, 16, 340000]]],
            ['daysAgo' => 1, 'customer' => null, 'tipe' => 'eceran', 'metode' => 'tunai', 'dibayar' => 3150000, 'tempoDays' => null, 'items' => [[$pBimoli, $uBimoliPch, 40, 37500], [$pGula, $uGulaPcs, 90, 18000]]],
            ['daysAgo' => 2, 'customer' => $cMasDanang, 'tipe' => 'grosir', 'metode' => 'tunai', 'dibayar' => 4760000, 'tempoDays' => null, 'items' => [[$pBerasRojo, $uRojoKarung, 14, 340000]]],
            ['daysAgo' => 3, 'customer' => null, 'tipe' => 'eceran', 'metode' => 'qris', 'dibayar' => 2610000, 'tempoDays' => null, 'items' => [[$pTelur, $uTelurKg, 90, 29000]]],
            ['daysAgo' => 4, 'customer' => $cBuJoko, 'tipe' => 'grosir', 'metode' => 'tunai', 'dibayar' => 4080000, 'tempoDays' => null, 'items' => [[$pBerasRojo, $uRojoKarung, 12, 340000]]],
            ['daysAgo' => 5, 'customer' => null, 'tipe' => 'eceran', 'metode' => 'tunai', 'dibayar' => 2240000, 'tempoDays' => null, 'items' => [[$pIndomie, $uIndomieDus, 20, 112000]]],
            ['daysAgo' => 6, 'customer' => $cPakBudi, 'tipe' => 'grosir', 'metode' => 'transfer', 'dibayar' => 3400000, 'tempoDays' => null, 'items' => [[$pBerasRojo, $uRojoKarung, 10, 340000]]],
        ];

        $seq = 1;
        foreach ($seedSales as $s) {
            $subtotal = 0;
            foreach ($s['items'] as [$prod, $unit, $q, $h]) {
                $subtotal += (int) round($q * $h);
            }
            $isKasbon = $s['metode'] === 'kasbon';
            $dibayar = min($subtotal, (int) $s['dibayar']);
            $tanggal = now()->subDays($s['daysAgo'])->setHour(9 + ($seq % 8))->setMinute(($seq * 7) % 60);

            $sale = Sale::create([
                'nomor' => 'TRX-'.$tanggal->format('Ymd').'-'.str_pad((string) $seq++, 4, '0', STR_PAD_LEFT),
                'customer_id' => $s['customer']?->id,
                'user_id' => $seq % 2 === 0 ? $kasir1->id : $kasir2->id,
                'tanggal' => $tanggal,
                'tipe_harga' => $s['tipe'],
                'subtotal' => $subtotal,
                'diskon' => 0,
                'total' => $subtotal,
                'metode_bayar' => $s['metode'],
                'jumlah_dibayar' => $dibayar,
                'kembalian' => 0,
                'jatuh_tempo' => $isKasbon ? now()->addDays($s['tempoDays'])->toDateString() : null,
                'status' => $isKasbon && $dibayar < $subtotal ? Sale::STATUS_KASBON : Sale::STATUS_LUNAS,
            ]);

            foreach ($s['items'] as [$prod, $unit, $q, $h]) {
                $qtyDasar = $q * ($unit?->isi_per_satuan ?? 1);
                SaleItem::create([
                    'sale_id' => $sale->id,
                    'product_id' => $prod->id,
                    'unit_id' => $unit?->id,
                    'qty' => $q,
                    'qty_dasar' => $qtyDasar,
                    'harga' => $h,
                    'harga_beli' => $prod->harga_beli,
                    'subtotal' => (int) round($q * $h),
                ]);
            }

            if ($isKasbon && $dibayar > 0) {
                DebtPayment::create([
                    'sale_id' => $sale->id,
                    'user_id' => $kasir1->id,
                    'tanggal' => now()->subDays(1),
                    'jumlah' => $dibayar,
                    'metode_bayar' => 'tunai',
                    'catatan' => 'Cicilan tahap 1',
                ]);
            }
        }

        // 9. Stock Movements & Price History sample
        StockMovement::create(['product_id' => $pBimoli->id, 'user_id' => $kasir1->id, 'jenis' => 'keluar', 'qty' => -2, 'stok_sebelum' => 56, 'stok_sesudah' => 54, 'keterangan' => 'Kasir POS #TRX-0491 (Pelanggan Warung)', 'tanggal' => now()->subHours(2)]);
        StockMovement::create(['product_id' => $pGula->id, 'user_id' => $admin->id, 'jenis' => 'masuk', 'qty' => 50, 'stok_sebelum' => 10, 'stok_sesudah' => 60, 'keterangan' => 'Penerimaan Faktur #PO-20261128-01 CV Pangan Makmur', 'tanggal' => now()->subHours(5)]);
        StockMovement::create(['product_id' => $pTelur->id, 'user_id' => $admin->id, 'jenis' => 'penyesuaian', 'qty' => -1.8, 'stok_sebelum' => 15.8, 'stok_sesudah' => 14, 'keterangan' => 'Penyesuaian Kerusakan: Telur pecah saat bongkar muat', 'tanggal' => now()->subDay()]);

        PriceHistory::create(['product_id' => $pTelur->id, 'user_id' => $admin->id, 'harga_lama' => 28000, 'harga_baru' => 29000, 'jenis' => 'jual', 'tanggal' => now()->subDays(2)]);
        PriceHistory::create(['product_id' => $pBerasRamos->id, 'user_id' => $admin->id, 'harga_lama' => 14000, 'harga_baru' => 14500, 'jenis' => 'jual', 'tanggal' => now()->subDays(5)]);

        // 10. Pengeluaran Operasional
        Expense::create(['user_id' => $admin->id, 'nama' => 'Gaji Kasir Shift (2 Karyawan)', 'kategori' => 'gaji', 'jumlah' => 4800000, 'tanggal' => now()->subDays(3)->toDateString()]);
        Expense::create(['user_id' => $admin->id, 'nama' => 'Tagihan Listrik Toko (PLN Pascabayar)', 'kategori' => 'listrik', 'jumlah' => 1850000, 'tanggal' => now()->subDays(8)->toDateString()]);
        Expense::create(['user_id' => $admin->id, 'nama' => 'Beli Kantong Plastik & Lakban Packing', 'kategori' => 'perlengkapan', 'jumlah' => 850000, 'tanggal' => now()->subDays(10)->toDateString()]);

        // 11. Pesan Antar & Order Online (WA / Katalog)
        DeliveryOrder::create([
            'nomor' => 'ORD-WA-081',
            'customer_id' => $cBuEndang->id,
            'nama_pelanggan' => 'Bu RT Endang',
            'telepon' => '085698765432',
            'alamat' => 'Blok B4 No. 12, Perum Graha Asri',
            'jarak' => '400m',
            'sumber' => 'whatsapp',
            'metode_bayar' => 'cod',
            'status' => 'konfirmasi',
            'total' => 448000,
            'items_json' => ['Beras Ramos 25kg × 1 Karung', 'Minyak Bimoli 2L × 2 Pch', 'Telur Ayam Negeri × 2 kg'],
            'catatan' => 'COD Tunai (Siapkan Kembalian)',
        ]);
        DeliveryOrder::create([
            'nomor' => 'ORD-WEB-079',
            'customer_id' => $cBuJoko->id,
            'nama_pelanggan' => 'Warung Mbak Yanti',
            'telepon' => '081234567890',
            'alamat' => 'Jl. Kenanga Raya No. 45',
            'jarak' => '850m',
            'sumber' => 'katalog_web',
            'metode_bayar' => 'kasbon',
            'status' => 'disiapkan',
            'total' => 615000,
            'items_json' => ['Indomie Goreng × 2 Dus', 'Gula Pasir Gulaku 1kg × 5 Bks', 'Minyak Kita 1L × 6 Pch'],
            'catatan' => 'Masuk Kasbon (Tempo 7 Hari)',
        ]);
        DeliveryOrder::create([
            'nomor' => 'ORD-WA-076',
            'nama_pelanggan' => 'Pak Hendra Wijaya',
            'telepon' => '081377889900',
            'alamat' => 'Cluster Melati Blok C1 No. 03',
            'jarak' => '1.2km',
            'sumber' => 'whatsapp',
            'metode_bayar' => 'qris',
            'status' => 'diantar',
            'kurir' => 'Mas Rudi (Motor Box)',
            'total' => 285000,
            'items_json' => ['Beras Pandan Wangi 10kg × 1 Sak', 'Aqua Galon × 3 Galon'],
            'catatan' => 'QRIS Lunas',
        ]);
        DeliveryOrder::create([
            'nomor' => 'ORD-WA-072',
            'nama_pelanggan' => 'Ibu Siti Aminah',
            'telepon' => '081566778899',
            'alamat' => 'Jl. Melati No. 08',
            'jarak' => '300m',
            'sumber' => 'whatsapp',
            'metode_bayar' => 'cod',
            'status' => 'selesai',
            'kurir' => 'Pak Agus (Sepeda Listrik)',
            'total' => 195000,
            'items_json' => ['Minyak Bimoli 2L × 3 Pch', 'Gula Pasir 1kg × 4 Pcs'],
            'catatan' => 'COD Tunai • Lunas',
        ]);
    }
}
