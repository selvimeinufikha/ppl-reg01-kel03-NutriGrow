<?php

namespace App\Http\Controllers;

use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AdminDataPenggunaController extends Controller
{
    /**
     * Tampilkan Halaman Data Pengguna (Keluarga & Orang Tua) - Portal Admin.
     * URL: GET /admin/data-pengguna
     */
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Silakan masuk ke Portal Admin untuk mengakses Data Pengguna.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (method_exists($user, 'isStaffOrAdmin') && !$user->isStaffOrAdmin()) {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Akses ditolak. Halaman ini khusus untuk Admin & Petugas Faskes.',
            ]);
        }

        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $adminName = $user->name ?: 'dr. Siti Nurhaliza, Sp.A';
        $adminEmail = $user->email;
        $adminRole = $isSuperAdmin ? 'Super Administrator' : ($user->role === 'nakes' ? 'Tenaga Kesehatan (Bidan/Dokter)' : 'Administrator Faskes');
        $faskesName = $user->faskes_name ?: 'Puskesmas Kecamatan Tebet & NutriGrow Health';
        $nipStr = $user->nip_str ?: 'STR-19880412-2023-019';

        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $query = User::where('role', 'user')->with(['anaks', 'kehamilanAktif']);

        // Search query
        $search = trim($request->input('search', ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('alamat', 'like', "%{$search}%");
            });
        }

        $penggunaList = $query->orderBy('created_at', 'desc')->get();

        // Statistics
        $totalPengguna = User::where('role', 'user')->count();
        $totalIbuHamil = User::where('role', 'user')->whereHas('kehamilanAktif')->count();
        $totalAnak = class_exists(\App\Models\Anak::class) ? \App\Models\Anak::count() : 0;
        $totalWilayah = User::where('role', 'user')->whereNotNull('faskes_name')->distinct('faskes_name')->count('faskes_name') ?: 1;

        return view('DashboardAdmin.data-pengguna', compact(
            'adminName',
            'adminEmail',
            'adminRole',
            'faskesName',
            'nipStr',
            'tanggalHariIni',
            'isSuperAdmin',
            'penggunaList',
            'search',
            'totalPengguna',
            'totalIbuHamil',
            'totalAnak',
            'totalWilayah'
        ));
    }

    /**
     * Simpan Pengguna Baru (Hanya Tenaga Kesehatan / Admin Biasa).
     * Super Admin Read-Only.
     */
    public function store(Request $request)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.pengguna.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk Data Pengguna. Pendaftaran data merupakan kewenangan Tenaga Kesehatan.',
            ]);
        }

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email',
            'phone' => 'nullable|string|max:20',
            'nik' => 'nullable|string|max:30',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|string|in:L,P',
            'alamat' => 'nullable|string|max:500',
            'password' => 'required|string',
            'faskes_name' => 'nullable|string|max:255',
        ]);

        $validated['role'] = 'user';
        $validated['password'] = Hash::make($validated['password']);
        $validated['status'] = 'active';

        $pengguna = User::create($validated);

        return redirect()->route('admin.pengguna.index')->with('success', "Akun pengguna keluarga '{$pengguna->name}' berhasil didaftarkan.");
    }

    /**
     * Perbarui Data Pengguna (Hanya Tenaga Kesehatan / Admin Biasa).
     * Super Admin Read-Only.
     */
    public function update(Request $request, $id)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.pengguna.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk Data Pengguna. Pengubahan data merupakan kewenangan Tenaga Kesehatan.',
            ]);
        }

        $pengguna = User::where('role', 'user')->findOrFail($id);

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'email' => 'required|email|max:255|unique:users,email,' . $pengguna->id,
            'phone' => 'nullable|string|max:20',
            'nik' => 'nullable|string|max:30',
            'tanggal_lahir' => 'nullable|date',
            'jenis_kelamin' => 'nullable|string|in:L,P',
            'alamat' => 'nullable|string|max:500',
            'password' => 'nullable|string',
            'faskes_name' => 'nullable|string|max:255',
        ]);

        if (!empty($validated['password'])) {
            $validated['password'] = Hash::make($validated['password']);
        } else {
            unset($validated['password']);
        }

        $pengguna->update($validated);

        return redirect()->route('admin.pengguna.index')->with('success', "Data pengguna '{$pengguna->name}' berhasil diperbarui.");
    }

    /**
     * Hapus Data Pengguna (Hanya Tenaga Kesehatan / Admin Biasa).
     * Super Admin Read-Only.
     */
    public function destroy($id)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.pengguna.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk Data Pengguna. Penghapusan data merupakan kewenangan Tenaga Kesehatan.',
            ]);
        }

        $pengguna = User::where('role', 'user')->findOrFail($id);
        $nama = $pengguna->name;
        $pengguna->delete();

        return redirect()->route('admin.pengguna.index')->with('success', "Data pengguna '{$nama}' berhasil dihapus dari sistem.");
    }
}
