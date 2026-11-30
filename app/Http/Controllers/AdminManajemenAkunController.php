<?php

namespace App\Http\Controllers;

use App\Models\User;
use App\Models\FasilitasKesehatan;
use App\Models\AdminActivityLog;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

class AdminManajemenAkunController extends Controller
{
    /**
     * Pastikan hanya akun dengan hak akses Super Admin yang diizinkan mengakses fitur ini.
     */
    protected function ensureSuperAdmin()
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Silakan masuk sebagai Super Administrator untuk mengakses fitur ini.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (!$user->isSuperAdmin()) {
            abort(403, 'Akses ditolak. Fitur Manajemen Akun Administrator hanya dapat diakses oleh Super Administrator.');
        }

        if (($user->status ?? 'active') === 'inactive') {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Akun Anda berstatus nonaktif.',
            ]);
        }

        return null;
    }

    /**
     * Dapatkan user admin yang sedang aktif atau fallback ke user demo.
     */
    protected function getActiveAdmin(): User
    {
        if (Auth::check()) {
            return Auth::user();
        }

        return User::firstOrCreate(
            ['email' => 'admin@nutrigrow.id'],
            [
                'name' => 'dr. Siti Nurhaliza, Sp.A',
                'password' => bcrypt('password123'),
                'role' => 'superadmin',
                'faskes_name' => 'Kementerian Kesehatan RI & NutriGrow Central',
                'nip_str' => 'STR-19880412-2023-019',
                'phone' => '081122334455',
                'jabatan' => 'Super Administrator / Dokter Spesialis Anak',
                'status' => 'active',
            ]
        );
    }

    /**
     * Tampilkan halaman utama Manajemen Akun Administrator & Nakes (PBI-028).
     */
    public function index(Request $request)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $currentAdmin = $this->getActiveAdmin();
        Carbon::setLocale('id');

        $query = User::whereIn('role', ['superadmin', 'admin', 'nakes', 'dokter', 'bidan', 'ahli_gizi', 'petugas']);

        // Filter Pencarian (Nama, Email, NIP/STR, Faskes)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nip_str', 'like', "%{$search}%")
                  ->orWhere('faskes_name', 'like', "%{$search}%")
                  ->orWhere('jabatan', 'like', "%{$search}%");
            });
        }

        // Filter Berdasarkan Role / Hak Akses
        if ($request->filled('role') && $request->role !== 'all') {
            $query->where('role', $request->role);
        }

        // Filter Berdasarkan Status
        if ($request->filled('status') && $request->status !== 'all') {
            $query->where('status', $request->status);
        }

        $adminList = $query->orderBy('created_at', 'desc')->get();

        // === HITUNG STATISTIK SESUAI DATA POSYANDU & TENAGA KESEHATAN ===
        $totalPosyandu = FasilitasKesehatan::where('jenis', 'posyandu')->count();

        // Ambil daftar Posyandu yang terdaftar
        $registeredPosyandus = FasilitasKesehatan::where('jenis', 'posyandu')->get();
        $allPosyanduNames = $registeredPosyandus->pluck('nama_fasilitas')->filter()->values()->toArray();
        $allPosyanduIds = $registeredPosyandus->pluck('id')->filter()->values()->toArray();

        // Nakes yang terdaftar dan bertugas di Posyandu
        $posyanduNakesUsers = User::whereIn('role', ['nakes', 'bidan', 'perawat', 'dokter', 'ahli_gizi'])
            ->get()
            ->filter(function ($u) use ($allPosyanduNames, $allPosyanduIds) {
                if (!empty($u->posyandu_id) && in_array($u->posyandu_id, $allPosyanduIds)) {
                    return true;
                }
                foreach ($allPosyanduNames as $pName) {
                    if (!empty($u->faskes_name) && (stripos($u->faskes_name, $pName) !== false || stripos($pName, $u->faskes_name) !== false)) {
                        return true;
                    }
                }
                return false;
            });

        $totalNakes = $posyanduNakesUsers->count();
        $totalNakesAktif = $posyanduNakesUsers->where('status', 'active')->count();

        // Jumlah kecamatan di Purwokerto yang memiliki Posyandu terdaftar
        $totalKecamatan = FasilitasKesehatan::where('jenis', 'posyandu')
            ->distinct('wilayah')
            ->count('wilayah');

        $totalAdmin = $totalPosyandu;
        $totalSuper = $totalKecamatan;
        $totalAktif = $totalNakesAktif;

        // === DATA POSYANDU PURWOKERTO & TENAGA KESEHATAN TERKAIT ===
        $kecamatanList = [
            'Kecamatan Purwokerto Timur',
            'Kecamatan Purwokerto Barat',
            'Kecamatan Purwokerto Utara',
            'Kecamatan Purwokerto Selatan',
        ];

        $posyanduQuery = FasilitasKesehatan::where('jenis', 'posyandu');

        $selectedKecamatan = $request->get('kecamatan', 'all');
        if ($selectedKecamatan !== 'all' && !empty($selectedKecamatan)) {
            $posyanduQuery->where('wilayah', $selectedKecamatan);
        }

        if ($request->filled('search_posyandu')) {
            $sp = $request->search_posyandu;
            $posyanduQuery->where(function ($q) use ($sp) {
                $q->where('nama_fasilitas', 'like', "%{$sp}%")
                  ->orWhere('alamat', 'like', "%{$sp}%")
                  ->orWhere('wilayah', 'like', "%{$sp}%");
            });
        }

        $posyanduList = $posyanduQuery->orderBy('wilayah')->orderBy('nama_fasilitas')->get();

        // Kaitkan akun nakes & admin yang ditugaskan di masing-masing Posyandu
        $allNakesUsers = User::whereIn('role', ['superadmin', 'admin', 'nakes', 'dokter', 'bidan', 'ahli_gizi', 'petugas'])->get();
        foreach ($posyanduList as $pos) {
            $pos->assigned_nakes = $allNakesUsers->filter(function ($u) use ($pos) {
                return !empty($u->faskes_name) && (
                    strcasecmp(trim($u->faskes_name), trim($pos->nama_fasilitas)) === 0 ||
                    stripos($u->faskes_name, $pos->nama_fasilitas) !== false ||
                    stripos($pos->nama_fasilitas, $u->faskes_name) !== false
                );
            })->values();
        }

        $kecamatanCounts = [];
        foreach ($kecamatanList as $kec) {
            $kecamatanCounts[$kec] = FasilitasKesehatan::where('jenis', 'posyandu')->where('wilayah', $kec)->count();
        }
        $totalPosyandu = FasilitasKesehatan::where('jenis', 'posyandu')->count();

        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $viewName = view()->exists('DashboardSuperAdmin.ManajemenAkun.index')
            ? 'DashboardSuperAdmin.ManajemenAkun.index'
            : (view()->exists('DashboardSuperAdmin.index') ? 'DashboardSuperAdmin.index' : 'DashboardAdmin.ManajemenAkun.index');

        return view($viewName, [
            'currentAdmin' => $currentAdmin,
            'adminName' => $currentAdmin->name,
            'adminRole' => $currentAdmin->role_label,
            'faskesName' => $currentAdmin->faskes_name ?? 'Kementerian Kesehatan RI',
            'tanggalHariIni' => $tanggalHariIni,
            'adminList' => $adminList,
            'totalAdmin' => $totalAdmin,
            'totalNakes' => $totalNakes,
            'totalSuper' => $totalSuper,
            'totalAktif' => $totalAktif,
            'posyanduList' => $posyanduList,
            'kecamatanList' => $kecamatanList,
            'kecamatanCounts' => $kecamatanCounts,
            'totalPosyandu' => $totalPosyandu,
            'totalKecamatan' => $totalKecamatan,
            'totalNakesAktif' => $totalNakesAktif,
            'selectedKecamatan' => $selectedKecamatan,
            'filterSearchPosyandu' => $request->get('search_posyandu', ''),
            'filterSearch' => $request->get('search', ''),
            'filterRole' => $request->get('role', 'all'),
            'filterStatus' => $request->get('status', 'all'),
        ]);
    }

    /**
     * Tampilkan formulir tambah akun administrator baru (PBI-028).
     */
    public function create()
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $currentAdmin = $this->getActiveAdmin();
        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        // Daftar faskes & posyandu untuk opsi dropdown cepat
        $posyandus = FasilitasKesehatan::where('jenis', 'posyandu')->pluck('nama_fasilitas')->toArray();
        $daftarFaskes = array_unique(array_merge($posyandus, [
            'Puskesmas Purwokerto Timur',
            'Puskesmas Purwokerto Barat',
            'Puskesmas Purwokerto Utara',
            'Puskesmas Purwokerto Selatan',
            'RSUD Margono Soekarjo Purwokerto',
            'Puskesmas Gambir',
            'Puskesmas Menteng',
        ]));

        $viewName = view()->exists('DashboardSuperAdmin.ManajemenAkun.create')
            ? 'DashboardSuperAdmin.ManajemenAkun.create'
            : 'DashboardAdmin.ManajemenAkun.create';

        return view($viewName, [
            'currentAdmin' => $currentAdmin,
            'adminName' => $currentAdmin->name,
            'adminRole' => $currentAdmin->role_label,
            'faskesName' => $currentAdmin->faskes_name ?? 'Kementerian Kesehatan RI',
            'tanggalHariIni' => $tanggalHariIni,
            'daftarFaskes' => $daftarFaskes,
        ]);
    }

    /**
     * Tampilkan halaman detail Posyandu & daftar akun nakes yang bertugas (PBI-028).
     */
    public function showPosyandu($id)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $currentAdmin = $this->getActiveAdmin();
        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $posyandu = FasilitasKesehatan::where('jenis', 'posyandu')->findOrFail($id);

        // Ambil seluruh akun nakes yang ditugaskan di Posyandu ini
        $allNakesUsers = User::whereIn('role', ['superadmin', 'admin', 'nakes', 'dokter', 'bidan', 'ahli_gizi', 'petugas'])->get();
        $assignedNakes = $allNakesUsers->filter(function ($u) use ($posyandu) {
            return !empty($u->faskes_name) && (
                strcasecmp(trim($u->faskes_name), trim($posyandu->nama_fasilitas)) === 0 ||
                stripos($u->faskes_name, $posyandu->nama_fasilitas) !== false ||
                stripos($posyandu->nama_fasilitas, $u->faskes_name) !== false
            );
        })->values();

        $viewName = view()->exists('DashboardSuperAdmin.ManajemenAkun.detail-posyandu')
            ? 'DashboardSuperAdmin.ManajemenAkun.detail-posyandu'
            : 'DashboardAdmin.ManajemenAkun.detail-posyandu';

        return view($viewName, [
            'currentAdmin' => $currentAdmin,
            'adminName' => $currentAdmin->name,
            'adminRole' => $currentAdmin->role_label,
            'faskesName' => $currentAdmin->faskes_name ?? 'Kementerian Kesehatan RI',
            'tanggalHariIni' => $tanggalHariIni,
            'posyandu' => $posyandu,
            'assignedNakes' => $assignedNakes,
        ]);
    }

    /**
     * Simpan akun administrator/nakes baru ke database (PBI-028).
     */
    public function store(Request $request)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'role' => ['required', 'string', 'in:superadmin,admin,nakes,dokter,bidan,ahli_gizi'],
            'password' => ['required', 'string', 'confirmed'],
            'faskes_name' => ['required', 'string', 'max:255'],
            'nip_str' => ['nullable', 'string', 'max:50'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:20'],
            'status' => ['nullable', 'string', 'in:active,inactive'],
            'posyandu_id' => ['nullable', 'integer'],
        ], [
            'name.required' => 'Nama lengkap dan gelar administrator wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Alamat email wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar untuk pengguna lain.',
            'role.required' => 'Hak akses / peran pengguna wajib dipilih.',
            'role.in' => 'Hak akses yang dipilih tidak valid.',
            'password.required' => 'Kata sandi wajib diisi.',
            'password.confirmed' => 'Konfirmasi kata sandi tidak cocok.',
            'faskes_name.required' => 'Fasilitas kesehatan penugasan wajib diisi.',
        ]);

        $newUser = User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => $validated['role'],
            'faskes_name' => trim($validated['faskes_name']),
            'nip_str' => !empty($validated['nip_str']) ? trim($validated['nip_str']) : null,
            'jabatan' => !empty($validated['jabatan']) ? trim($validated['jabatan']) : null,
            'phone' => !empty($validated['phone']) ? trim($validated['phone']) : null,
            'status' => $validated['status'] ?? 'active',
        ]);

        // PBI-030: Catat log aktivitas penambahan akun baru oleh Super Admin
        AdminActivityLog::record(
            action: 'TAMBAH_AKUN',
            description: "Menambahkan akun administrator baru '{$newUser->name}' dengan hak akses {$newUser->role_label} di {$newUser->faskes_name}.",
            targetUser: $newUser,
            oldValues: null,
            newValues: [
                'name' => $newUser->name,
                'email' => $newUser->email,
                'role' => $newUser->role,
                'faskes_name' => $newUser->faskes_name,
                'status' => $newUser->status,
                'jabatan' => $newUser->jabatan,
                'nip_str' => $newUser->nip_str,
            ]
        );

        if ($request->filled('posyandu_id')) {
            $redirectDetail = request()->routeIs('superadmin.*') || request()->is('superadmin/*')
                ? 'superadmin.akun.posyandu.detail'
                : 'admin.akun.posyandu.detail';
            return redirect()->route($redirectDetail, $request->posyandu_id)
                ->with('success', "Akun Tenaga Kesehatan baru '{$newUser->name}' berhasil didaftarkan untuk {$newUser->faskes_name}!");
        }

        $redirectRoute = request()->routeIs('superadmin.*') || request()->is('superadmin/*')
            ? (Route::has('superadmin.akun.index') ? 'superadmin.akun.index' : 'admin.akun.index')
            : 'admin.akun.index';

        return redirect()->route($redirectRoute)
            ->with('success', "Akun Tenaga Kesehatan baru '{$newUser->name}' ({$newUser->role_label}) berhasil didaftarkan untuk {$newUser->faskes_name}!");
    }

    /**
     * Simpan data Posyandu baru ke wilayah Purwokerto.
     */
    public function storePosyandu(Request $request)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $validated = $request->validate([
            'nama_posyandu' => ['required', 'string', 'min:3', 'max:255'],
            'wilayah' => ['required', 'string', 'in:Kecamatan Purwokerto Timur,Kecamatan Purwokerto Barat,Kecamatan Purwokerto Utara,Kecamatan Purwokerto Selatan'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
            'alamat' => ['required', 'string', 'max:255'],
            'jam_layanan' => ['nullable', 'string', 'max:100'],
            'kontak' => ['nullable', 'string', 'max:50'],
            'pic' => ['nullable', 'string', 'max:100'],
        ], [
            'nama_posyandu.required' => 'Nama Posyandu wajib diisi.',
            'nama_posyandu.min' => 'Nama Posyandu minimal 3 karakter.',
            'wilayah.required' => 'Kecamatan di Purwokerto wajib dipilih.',
            'wilayah.in' => 'Kecamatan harus salah satu dari: Purwokerto Timur, Purwokerto Barat, Purwokerto Utara, atau Purwokerto Selatan.',
            'alamat.required' => 'Alamat Posyandu wajib diisi.',
        ]);

        $alamatLengkap = trim($validated['alamat']);
        if (!empty($validated['kelurahan'])) {
            $alamatLengkap = 'Kel. ' . trim($validated['kelurahan']) . ', ' . $alamatLengkap;
        }

        $coords = match($validated['wilayah']) {
            'Kecamatan Purwokerto Timur' => ['lat' => -7.4243, 'lng' => 109.2450],
            'Kecamatan Purwokerto Barat' => ['lat' => -7.4215, 'lng' => 109.2150],
            'Kecamatan Purwokerto Utara' => ['lat' => -7.4010, 'lng' => 109.2380],
            'Kecamatan Purwokerto Selatan' => ['lat' => -7.4420, 'lng' => 109.2320],
            default => ['lat' => -7.4243, 'lng' => 109.2304],
        };

        $posyandu = FasilitasKesehatan::create([
            'nama_fasilitas' => trim($validated['nama_posyandu']),
            'kode_faskes' => 'POS-' . strtoupper(substr(uniqid(), -5)),
            'jenis' => 'posyandu',
            'akreditasi' => 'Strata Mandiri',
            'alamat' => $alamatLengkap,
            'wilayah' => $validated['wilayah'],
            'jam_layanan' => !empty($validated['jam_layanan']) ? trim($validated['jam_layanan']) : 'Setiap Rabu minggu ke-2 (08.30 - 11.30 WIB)',
            'kontak' => !empty($validated['kontak']) ? trim($validated['kontak']) : '0812-3456-7890',
            'pic' => !empty($validated['pic']) ? trim($validated['pic']) : null,
            'latitude' => $coords['lat'],
            'longitude' => $coords['lng'],
            'status' => 'aktif',
        ]);

        AdminActivityLog::record(
            action: 'TAMBAH_POSYANDU',
            description: "Menambahkan data Posyandu baru '{$posyandu->nama_fasilitas}' di {$posyandu->wilayah}.",
            targetUser: null,
            oldValues: null,
            newValues: [
                'nama_fasilitas' => $posyandu->nama_fasilitas,
                'wilayah' => $posyandu->wilayah,
                'alamat' => $posyandu->alamat,
                'jam_layanan' => $posyandu->jam_layanan,
            ]
        );

        $redirectRoute = request()->routeIs('superadmin.*') || request()->is('superadmin/*')
            ? (Route::has('superadmin.akun.index') ? 'superadmin.akun.index' : 'admin.akun.index')
            : 'admin.akun.index';

        return redirect()->route($redirectRoute)
            ->with('success', "Data Posyandu '{$posyandu->nama_fasilitas}' ({$posyandu->wilayah}) berhasil didaftarkan!");
    }

    /**
     * Tampilkan form edit akun administrator (PBI-029).
     */
    public function edit($id)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $currentAdmin = $this->getActiveAdmin();
        $admin = User::findOrFail($id);
        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $daftarFaskes = [
            'Puskesmas Gambir',
            'Puskesmas Menteng',
            'Puskesmas Kebayoran Baru',
            'RSUD Tarakan Jakarta',
            'RSIA Bunda Sehat',
            'Posyandu Melati II',
            'Dinas Kesehatan Provinsi DKI Jakarta',
        ];

        $viewName = view()->exists('DashboardSuperAdmin.ManajemenAkun.edit')
            ? 'DashboardSuperAdmin.ManajemenAkun.edit'
            : (view()->exists('DashboardAdmin.ManajemenAkun.edit') ? 'DashboardAdmin.ManajemenAkun.edit' : 'DashboardAdmin.ManajemenAkun.create');

        return view($viewName, [
            'currentAdmin' => $currentAdmin,
            'adminName' => $currentAdmin->name,
            'adminRole' => $currentAdmin->role_label,
            'faskesName' => $currentAdmin->faskes_name ?? 'Kementerian Kesehatan RI',
            'tanggalHariIni' => $tanggalHariIni,
            'admin' => $admin,
            'targetUser' => $admin,
            'daftarFaskes' => $daftarFaskes,
        ]);
    }

    /**
     * Perbarui hak akses dan status akun administrator (PBI-029).
     */
    public function update(Request $request, $id)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $admin = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'role' => ['required', 'string', 'in:superadmin,admin,nakes,dokter,bidan,ahli_gizi'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'faskes_name' => ['nullable', 'string', 'max:255'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'nip_str' => ['nullable', 'string', 'max:50'],
            'phone' => ['nullable', 'string', 'max:20'],
        ], [
            'role.required' => 'Hak akses / peran wajib dipilih.',
            'role.in' => 'Hak akses yang dipilih tidak valid.',
            'status.required' => 'Status akun wajib dipilih.',
            'status.in' => 'Status akun harus aktif atau nonaktif.',
        ]);

        $oldValues = [
            'role' => $admin->role,
            'role_label' => $admin->role_label,
            'status' => $admin->status,
            'faskes_name' => $admin->faskes_name,
            'jabatan' => $admin->jabatan,
            'nip_str' => $admin->nip_str,
        ];

        if ($request->filled('name')) {
            $admin->name = trim($request->name);
        }

        $admin->role = $validated['role'];
        $admin->status = $validated['status'];

        if ($request->filled('faskes_name')) {
            $admin->faskes_name = trim($validated['faskes_name']);
        }

        if ($request->has('jabatan')) {
            $admin->jabatan = !empty($validated['jabatan']) ? trim($validated['jabatan']) : null;
        }

        if ($request->has('nip_str')) {
            $admin->nip_str = !empty($validated['nip_str']) ? trim($validated['nip_str']) : null;
        }

        if ($request->has('phone')) {
            $admin->phone = !empty($validated['phone']) ? trim($validated['phone']) : null;
        }

        $admin->save();

        // PBI-030: Catat log aktivitas perubahan hak akses & data akun
        AdminActivityLog::record(
            action: 'UBAH_HAK_AKSES',
            description: "Memperbarui hak akses/data akun '{$admin->name}': Peran [{$oldValues['role_label']} → {$admin->role_label}], Status [" . ($oldValues['status'] === 'active' ? 'Aktif' : 'Nonaktif') . " → " . ($admin->status === 'active' ? 'Aktif' : 'Nonaktif') . "].",
            targetUser: $admin,
            oldValues: $oldValues,
            newValues: [
                'role' => $admin->role,
                'role_label' => $admin->role_label,
                'status' => $admin->status,
                'faskes_name' => $admin->faskes_name,
                'jabatan' => $admin->jabatan,
                'nip_str' => $admin->nip_str,
            ]
        );

        // Segera perbarui state session jika user yang diedit sedang login saat ini
        if (Auth::check() && Auth::id() === $admin->id) {
            Auth::setUser($admin->fresh());
        }

        $redirectRoute = request()->routeIs('superadmin.*') || request()->is('superadmin/*')
            ? (Route::has('superadmin.akun.index') ? 'superadmin.akun.index' : 'admin.akun.index')
            : 'admin.akun.index';

        return redirect()->route($redirectRoute)
            ->with('success', "Hak akses dan status akun '{$admin->name}' ({$admin->role_label}) berhasil diperbarui!");
    }

    /**
     * Beralih cepat status aktif/nonaktif akun (PBI-029).
     */
    public function toggleStatus($id)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $admin = User::findOrFail($id);
        $oldStatus = $admin->status ?? 'active';
        $admin->status = ($oldStatus === 'inactive') ? 'active' : 'inactive';
        $admin->save();

        // PBI-030: Catat log aktivitas perubahan status aktif/nonaktif akun
        AdminActivityLog::record(
            action: 'TOGGLE_STATUS',
            description: "Mengubah status akun '{$admin->name}' ({$admin->role_label}) dari " . ($oldStatus === 'active' ? 'Aktif' : 'Nonaktif') . " menjadi " . ($admin->status === 'active' ? 'Aktif' : 'Nonaktif') . ".",
            targetUser: $admin,
            oldValues: ['status' => $oldStatus],
            newValues: ['status' => $admin->status]
        );

        if (Auth::check() && Auth::id() === $admin->id) {
            Auth::setUser($admin->fresh());
        }

        $statusText = $admin->status === 'active' ? 'diaktifkan' : 'dinonaktifkan';
        return back()->with('success', "Status akun '{$admin->name}' berhasil {$statusText} dan langsung berlaku!");
    }

    /**
     * Perbarui data akun tenaga kesehatan langsung dari halaman Posyandu.
     */
    public function updateNakes(Request $request, $id)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $nakes = User::findOrFail($id);

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email,' . $nakes->id],
            'phone' => ['nullable', 'string', 'max:20'],
            'jabatan' => ['nullable', 'string', 'max:100'],
            'nip_str' => ['nullable', 'string', 'max:50'],
            'status' => ['required', 'string', 'in:active,inactive'],
            'password' => ['nullable', 'string', 'confirmed'],
            'posyandu_id' => ['nullable', 'integer'],
        ], [
            'name.required' => 'Nama lengkap tenaga kesehatan wajib diisi.',
            'name.min' => 'Nama lengkap minimal 2 karakter.',
            'email.required' => 'Alamat email dinas wajib diisi.',
            'email.email' => 'Format email tidak valid.',
            'email.unique' => 'Alamat email sudah digunakan oleh akun lain.',
            'status.required' => 'Status akun wajib dipilih.',
            'status.in' => 'Status akun tidak valid.',
            'password.confirmed' => 'Konfirmasi kata sandi baru tidak cocok.',
        ]);

        $oldValues = [
            'name' => $nakes->name,
            'email' => $nakes->email,
            'phone' => $nakes->phone,
            'jabatan' => $nakes->jabatan,
            'nip_str' => $nakes->nip_str,
            'status' => $nakes->status,
        ];

        $nakes->name = trim($validated['name']);
        $nakes->email = strtolower(trim($validated['email']));
        $nakes->phone = !empty($validated['phone']) ? trim($validated['phone']) : null;
        $nakes->jabatan = !empty($validated['jabatan']) ? trim($validated['jabatan']) : null;
        $nakes->nip_str = !empty($validated['nip_str']) ? trim($validated['nip_str']) : null;
        $nakes->status = $validated['status'];

        if (!empty($validated['password'])) {
            $nakes->password = Hash::make($validated['password']);
        }

        $nakes->save();

        AdminActivityLog::record(
            action: 'EDIT_AKUN_NAKES',
            description: "Memperbarui data akun tenaga kesehatan '{$nakes->name}' ({$nakes->email}) di {$nakes->faskes_name}.",
            targetUser: $nakes,
            oldValues: $oldValues,
            newValues: [
                'name' => $nakes->name,
                'email' => $nakes->email,
                'phone' => $nakes->phone,
                'jabatan' => $nakes->jabatan,
                'nip_str' => $nakes->nip_str,
                'status' => $nakes->status,
            ]
        );

        if (Auth::check() && Auth::id() === $nakes->id) {
            Auth::setUser($nakes->fresh());
        }

        $posyanduId = $request->input('posyandu_id');
        if ($posyanduId) {
            $redirectRoute = request()->routeIs('superadmin.*') || request()->is('superadmin/*')
                ? 'superadmin.akun.posyandu.detail'
                : 'admin.akun.posyandu.detail';
            return redirect()->route($redirectRoute, $posyanduId)
                ->with('success', "Data akun tenaga kesehatan '{$nakes->name}' berhasil diperbarui!");
        }

        return redirect()->back()
            ->with('success', "Data akun tenaga kesehatan '{$nakes->name}' berhasil diperbarui!");
    }

    /**
     * Hapus akun tenaga kesehatan dari Posyandu.
     */
    public function destroyNakes(Request $request, $id)
    {
        if ($redirect = $this->ensureSuperAdmin()) {
            return $redirect;
        }

        $nakes = User::findOrFail($id);
        $nakesName = $nakes->name;
        $faskesName = $nakes->faskes_name;

        AdminActivityLog::record(
            action: 'HAPUS_AKUN_NAKES',
            description: "Menghapus akun tenaga kesehatan '{$nakesName}' dari {$faskesName}.",
            targetUser: null,
            oldValues: [
                'name' => $nakes->name,
                'email' => $nakes->email,
                'jabatan' => $nakes->jabatan,
                'faskes_name' => $nakes->faskes_name,
            ],
            newValues: null
        );

        $nakes->delete();

        $posyanduId = $request->input('posyandu_id');
        if ($posyanduId) {
            $redirectRoute = request()->routeIs('superadmin.*') || request()->is('superadmin/*')
                ? 'superadmin.akun.posyandu.detail'
                : 'admin.akun.posyandu.detail';
            return redirect()->route($redirectRoute, $posyanduId)
                ->with('success', "Akun tenaga kesehatan '{$nakesName}' berhasil dihapus!");
        }

        return redirect()->back()
            ->with('success', "Akun tenaga kesehatan '{$nakesName}' berhasil dihapus!");
    }

    /**
     * Pastikan akun contoh admin tersedia untuk eksplorasi.
     */
    protected function ensureDemoAccounts(): void
    {
        if (User::whereIn('role', ['admin', 'nakes', 'dokter', 'bidan'])->count() < 3) {
            User::firstOrCreate(
                ['email' => 'bidan.anita@nutrigrow.id'],
                [
                    'name' => 'Bdn. Anita Rahmawati, S.Tr.Keb',
                    'password' => bcrypt('password123'),
                    'role' => 'bidan',
                    'faskes_name' => 'Puskesmas Gambir',
                    'nip_str' => 'STR-19920815-2022-044',
                    'phone' => '081234567891',
                    'jabatan' => 'Bidan Koordinator KIA',
                    'status' => 'active',
                ]
            );

            User::firstOrCreate(
                ['email' => 'ahli.gizi@nutrigrow.id'],
                [
                    'name' => 'Dimas Maulana, S.Gz',
                    'password' => bcrypt('password123'),
                    'role' => 'ahli_gizi',
                    'faskes_name' => 'Puskesmas Menteng',
                    'nip_str' => 'STR-19950311-2023-088',
                    'phone' => '081298765431',
                    'jabatan' => 'Nutrisionis Pelaksana Lanjutan',
                    'status' => 'active',
                ]
            );

            User::firstOrCreate(
                ['email' => 'admin.faskes@nutrigrow.id'],
                [
                    'name' => 'Hendra Setiawan, S.Kom',
                    'password' => bcrypt('password123'),
                    'role' => 'admin',
                    'faskes_name' => 'RSUD Tarakan Jakarta',
                    'nip_str' => 'NIP-19850720-2010-001',
                    'phone' => '081345678910',
                    'jabatan' => 'Administrator Sistem Informasi Kesehatan',
                    'status' => 'active',
                ]
            );
        }
    }

    /**
     * Pastikan beberapa data Posyandu contoh tersedia di 4 kecamatan Purwokerto.
     */
    protected function ensureDemoPosyandus(): void
    {
        $purwokertoKecamatan = [
            'Kecamatan Purwokerto Timur' => [
                [
                    'nama' => 'Posyandu Melati 01',
                    'kel' => 'Sokanegara',
                    'alamat' => 'Jl. Gatot Subroto No. 14, RT 02/RW 04',
                    'jam' => 'Setiap Rabu minggu ke-1 (08.00 - 11.30 WIB)',
                    'kontak' => '08122334401',
                    'pic' => 'Bdn. Anita Rahmawati, S.Tr.Keb',
                    'lat' => -7.4243,
                    'lng' => 109.2450,
                ],
                [
                    'nama' => 'Posyandu Kasih Ibu 03',
                    'kel' => 'Kranji',
                    'alamat' => 'Jl. dr. Angka No. 45, RT 01/RW 02',
                    'jam' => 'Setiap Selasa minggu ke-2 (08.30 - 12.00 WIB)',
                    'kontak' => '08122334402',
                    'pic' => 'Ibu Hartini (Kader Utama)',
                    'lat' => -7.4220,
                    'lng' => 109.2480,
                ],
            ],
            'Kecamatan Purwokerto Barat' => [
                [
                    'nama' => 'Posyandu Mawar Sejahtera',
                    'kel' => 'Rejasari',
                    'alamat' => 'Jl. Pasir Muncang RT 03/RW 01',
                    'jam' => 'Setiap Kamis minggu ke-2 (08.00 - 11.00 WIB)',
                    'kontak' => '08122334403',
                    'pic' => 'Ibu Sri Wahyuni',
                    'lat' => -7.4215,
                    'lng' => 109.2150,
                ],
                [
                    'nama' => 'Posyandu Cempaka Asri',
                    'kel' => 'Kedungwuluh',
                    'alamat' => 'Jl. KS Tubun Gang 2, RT 05/RW 02',
                    'jam' => 'Setiap Senin minggu ke-1 (08.30 - 11.30 WIB)',
                    'kontak' => '08122334404',
                    'pic' => 'Ibu Ningsih',
                    'lat' => -7.4230,
                    'lng' => 109.2180,
                ],
            ],
            'Kecamatan Purwokerto Utara' => [
                [
                    'nama' => 'Posyandu Dahlia Ceria',
                    'kel' => 'Bancarkembar',
                    'alamat' => 'Jl. Kampus No. 8, RT 02/RW 05',
                    'jam' => 'Setiap Rabu minggu ke-2 (08.00 - 11.30 WIB)',
                    'kontak' => '08122334405',
                    'pic' => 'Dimas Maulana, S.Gz',
                    'lat' => -7.4010,
                    'lng' => 109.2380,
                ],
                [
                    'nama' => 'Posyandu Kenanga Bersinar',
                    'kel' => 'Grendeng',
                    'alamat' => 'Jl. HR Bunyamin No. 21, RT 01/RW 03',
                    'jam' => 'Setiap Jumat minggu ke-1 (08.00 - 10.30 WIB)',
                    'kontak' => '08122334406',
                    'pic' => 'Ibu Rahayu',
                    'lat' => -7.3990,
                    'lng' => 109.2410,
                ],
            ],
            'Kecamatan Purwokerto Selatan' => [
                [
                    'nama' => 'Posyandu Tunas Bangsa',
                    'kel' => 'Karangklesem',
                    'alamat' => 'Jl. Wahid Hasyim No. 19, RT 04/RW 02',
                    'jam' => 'Setiap Selasa minggu ke-3 (08.00 - 11.30 WIB)',
                    'kontak' => '08122334407',
                    'pic' => 'Bdn. Ratna Dewi, Amd.Keb',
                    'lat' => -7.4420,
                    'lng' => 109.2320,
                ],
                [
                    'nama' => 'Posyandu Teratai Indah',
                    'kel' => 'Teluk',
                    'alamat' => 'Jl. Sultan Agung No. 64, RT 03/RW 01',
                    'jam' => 'Setiap Kamis minggu ke-1 (08.30 - 11.30 WIB)',
                    'kontak' => '08122334408',
                    'pic' => 'Ibu Suparmi',
                    'lat' => -7.4450,
                    'lng' => 109.2350,
                ],
            ],
        ];

        foreach ($purwokertoKecamatan as $kecamatan => $items) {
            foreach ($items as $item) {
                FasilitasKesehatan::firstOrCreate(
                    ['nama_fasilitas' => $item['nama']],
                    [
                        'kode_faskes' => 'POS-' . strtoupper(substr(md5($item['nama']), 0, 5)),
                        'jenis' => 'posyandu',
                        'akreditasi' => 'Strata Mandiri',
                        'alamat' => 'Kel. ' . $item['kel'] . ', ' . $item['alamat'],
                        'wilayah' => $kecamatan,
                        'jam_layanan' => $item['jam'],
                        'kontak' => $item['kontak'],
                        'pic' => $item['pic'],
                        'latitude' => $item['lat'],
                        'longitude' => $item['lng'],
                        'status' => 'aktif',
                    ]
                );
            }
        }
    }
}
