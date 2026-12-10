<?php

namespace App\Http\Controllers;

use App\Models\Sale;
use App\Models\StoreSetting;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class SettingController extends Controller
{
    public function index(): View
    {
        $users = User::query()->orderBy('id')->get();
        $settings = StoreSetting::allAsMap();
        $totalKasbonAktif = (int) Sale::query()
            ->where('status', Sale::STATUS_KASBON)
            ->selectRaw('COALESCE(SUM(total - jumlah_dibayar), 0) as s')
            ->value('s');

        return view('settings.index', [
            'users' => $users,
            'settings' => $settings,
            'totalKasbonAktif' => $totalKasbonAktif,
        ]);
    }

    public function updateStore(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama_toko' => ['required', 'string', 'max:120'],
            'sub_nama' => ['nullable', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:80'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'footer_struk' => ['nullable', 'string', 'max:300'],
            'lebar_struk' => ['required', 'in:58mm,80mm'],
            'plafon_kasbon' => ['required', 'integer', 'min:0'],
            'izinkan_stok_minus' => ['nullable', 'in:0,1'],
            'shift_aktif' => ['nullable', 'string', 'max:40'],
        ]);

        $data['izinkan_stok_minus'] = $request->boolean('izinkan_stok_minus') ? '1' : '0';

        foreach ($data as $key => $value) {
            StoreSetting::setValue($key, (string) $value);
        }

        return back()->with('success', 'Pengaturan toko & format struk berhasil disimpan.');
    }

    public function storeUser(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'username' => ['required', 'string', 'max:60', 'unique:users,username'],
            'email' => ['nullable', 'email', 'unique:users,email'],
            'role' => ['required', 'in:admin,kasir'],
            'shift' => ['nullable', 'string', 'max:60'],
            'pin' => ['required', 'string', 'min:4', 'max:6'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'password' => ['required', 'string', 'min:6'],
        ]);

        User::create([
            ...$data,
            'password' => Hash::make($data['password']),
            'is_active' => true,
        ]);

        return back()->with('success', 'Akun karyawan baru berhasil dibuat.');
    }

    public function toggleUser(User $user): RedirectResponse
    {
        if ($user->id === auth()->id()) {
            return back()->with('error', 'Tidak dapat menonaktifkan akun sendiri.');
        }

        $user->update(['is_active' => ! $user->is_active]);

        return back()->with('success', 'Status akun '.$user->name.' berhasil diubah.');
    }

    public function backupDatabase(): BinaryFileResponse|RedirectResponse|\Symfony\Component\HttpFoundation\StreamedResponse
    {
        if (config('database.default') === 'sqlite') {
            $dbPath = database_path('database.sqlite');
            if (! file_exists($dbPath)) {
                return back()->with('error', 'File database SQLite tidak ditemukan.');
            }

            return response()->download($dbPath, 'backup-tokosembako-'.now()->format('Ymd-His').'.sqlite');
        }

        $tables = ['users', 'categories', 'suppliers', 'customers', 'products', 'product_units', 'purchases', 'purchase_items', 'sales', 'sale_items', 'debt_payments', 'stock_movements', 'price_history', 'expenses', 'delivery_orders', 'store_settings'];
        $snapshot = [];
        foreach ($tables as $t) {
            if (\Illuminate\Support\Facades\Schema::hasTable($t)) {
                $snapshot[$t] = \Illuminate\Support\Facades\DB::table($t)->get()->all();
            }
        }

        return response()->streamDownload(function () use ($snapshot): void {
            echo json_encode($snapshot, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
        }, 'backup-tokosembako-mysql-'.now()->format('Ymd-His').'.json', ['Content-Type' => 'application/json']);
    }
}
