<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\Sale;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $query = Customer::query()->withCount('sales');

        if ($search = $request->query('q')) {
            $query->where(fn ($q) => $q->where('nama', 'like', "%{$search}%")->orWhere('telepon', 'like', "%{$search}%"));
        }
        if ($tipe = $request->query('tipe')) {
            $query->where('tipe', $tipe);
        }

        $customers = $query->orderByDesc('poin')->paginate(12)->withQueryString();

        $totalPelanggan = Customer::query()->count();
        $memberAktif = Customer::query()->where('is_member', true)->count();
        $totalPoin = (int) Customer::query()->sum('poin');
        $rataBelanja = (int) round((float) Sale::query()->avg('total'));
        $topCustomers = Customer::query()->orderByDesc('poin')->limit(3)->get();

        return view('customers.index', [
            'customers' => $customers,
            'totalPelanggan' => $totalPelanggan,
            'memberAktif' => $memberAktif,
            'totalPoin' => $totalPoin,
            'rataBelanja' => $rataBelanja,
            'topCustomers' => $topCustomers,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'tipe' => ['required', 'in:eceran,grosir,warung'],
            'is_member' => ['nullable', 'boolean'],
            'batas_kasbon' => ['nullable', 'integer', 'min:0'],
        ]);

        Customer::create([
            ...$data,
            'is_member' => $request->boolean('is_member', true),
            'batas_kasbon' => (int) ($data['batas_kasbon'] ?? 0),
        ]);

        return back()->with('success', 'Pelanggan baru berhasil didaftarkan.');
    }

    public function update(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'nama' => ['required', 'string', 'max:120'],
            'telepon' => ['nullable', 'string', 'max:32'],
            'alamat' => ['nullable', 'string', 'max:255'],
            'tipe' => ['required', 'in:eceran,grosir,warung'],
            'batas_kasbon' => ['nullable', 'integer', 'min:0'],
        ]);

        $customer->update([
            ...$data,
            'batas_kasbon' => (int) ($data['batas_kasbon'] ?? 0),
        ]);

        return back()->with('success', 'Data pelanggan '.$customer->nama.' berhasil diperbarui.');
    }

    public function redeem(Request $request, Customer $customer): RedirectResponse
    {
        $data = $request->validate([
            'poin' => ['required', 'integer', 'min:100'],
        ]);

        if ($customer->poin < $data['poin']) {
            return back()->with('error', 'Poin pelanggan tidak mencukupi.');
        }

        $customer->decrement('poin', (int) $data['poin']);
        $nilai = (int) $data['poin'] * 100;

        return back()->with('success', $data['poin'].' poin ditukar menjadi voucher '.rupiah($nilai).' untuk '.$customer->nama.'.');
    }
}
