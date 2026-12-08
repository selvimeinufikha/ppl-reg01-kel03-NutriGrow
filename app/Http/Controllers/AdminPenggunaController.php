<?php

namespace App\Http\Controllers;

use App\Models\AdminActivityLog;
use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class AdminPenggunaController extends Controller
{
    /**
     * Pastikan akses hanya diberikan kepada Tenaga Kesehatan / Admin / Super Admin.
     */
    protected function ensureStaffOrAdmin(): ?RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Silakan masuk ke Portal Admin & Tenaga Kesehatan untuk mengakses Data Pengguna.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (method_exists($user, 'isStaffOrAdmin') && !$user->isStaffOrAdmin()) {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Akses ditolak. Halaman ini khusus untuk Tenaga Kesehatan & Administrator Faskes.',
            ]);
        }

        if (($user->status ?? 'active') === 'inactive') {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Akun Anda dinonaktifkan oleh Administrator. Akses ke sistem ditangguhkan.',
            ]);
        }

        return null;
    }

    /**
     * Base query untuk daftar akun pengguna (pasien / ibu hamil / orang tua / wali).
     */
    protected function basePenggunaQuery()
    {
        return User::where(function ($q) {
            $q->where('role', 'user')
              ->orWhereNull('role');
        });
    }

    /**
     * F-19: Tampilkan halaman daftar & pencarian akun pengguna (Admin / Tenaga Kesehatan).
     * Acceptance Criteria:
     * - Daftar akun dapat dicari menurut nama atau email.
     * - Jika pengguna tidak ditemukan, tampil pesan hasil kosong.
     */
    public function index(Request $request): View|RedirectResponse|JsonResponse
    {
        if ($redirect = $this->ensureStaffOrAdmin()) {
            return $redirect;
        }

        /** @var User $admin */
        $admin = Auth::user();
        Carbon::setLocale('id');

        $adminName = $admin->name ?: 'dr. Siti Nurhaliza, Sp.A';
        $adminEmail = $admin->email;
        $adminRole = $admin->role_label ?? 'Administrator Faskes';
        $faskesName = $admin->faskes_name ?: 'Puskesmas Gambir';
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        // Hitung statistik agregat murni dari database (0 jika belum ada data)
        $totalPengguna = $this->basePenggunaQuery()->count();
        $baruMingguIni = $this->basePenggunaQuery()
            ->where('created_at', '>=', Carbon::now()->subDays(7))
            ->count();

        $terverifikasiCount = $this->basePenggunaQuery()
            ->whereNotNull('verified_at')
            ->count();

        $terverifikasiPct = $totalPengguna > 0
            ? round(($terverifikasiCount / $totalPengguna) * 100, 1)
            : 0;

        $ibuHamilAktifCount = $this->basePenggunaQuery()
            ->whereHas('kehamilanAktif')
            ->count();

        $memilikiBalitaCount = $this->basePenggunaQuery()
            ->whereHas('anaks')
            ->count();

        $balitaTerdaftarCount = Anak::whereHas('user', function ($q) {
            $q->where('role', 'user')->orWhereNull('role');
        })->count();

        $menungguVerifikasiCount = $this->basePenggunaQuery()
            ->whereNull('verified_at')
            ->count();

        // Query daftar akun pengguna dengan relasi keluarga & rekam pemeriksaan
        $query = $this->basePenggunaQuery()->with([
            'pasangan',
            'kehamilanAktif.pemeriksaanTerbaru',
            'kehamilans.pemeriksaans.nakes',
            'pemeriksaanKehamilans.kehamilan',
            'anaks.riwayatTumbuhKembang',
        ]);

        // Filter Pencarian berdasarkan Nama atau Email (serta dukungan NIK / No HP)
        $search = trim((string) ($request->input('search') ?? $request->input('q') ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%")
                  ->orWhere('no_telepon', 'like', "%{$search}%")
                  ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        // Filter Dropdown Status Verifikasi
        $filterVerifikasi = $request->input('verifikasi', 'all');
        if ($filterVerifikasi === 'terverifikasi') {
            $query->whereNotNull('verified_at');
        } elseif ($filterVerifikasi === 'menunggu') {
            $query->whereNull('verified_at');
        }

        // Filter Dropdown Status Akun
        $filterStatus = $request->input('status', 'all');
        if ($filterStatus === 'active') {
            $query->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status');
            });
        } elseif ($filterStatus === 'inactive') {
            $query->where('status', 'inactive');
        }

        // Filter Tab Kategori
        $tab = $request->input('tab', 'semua');
        if ($tab === 'ibu_hamil') {
            $query->whereHas('kehamilanAktif');
        } elseif ($tab === 'balita') {
            $query->whereHas('anaks');
        } elseif ($tab === 'menunggu_verifikasi') {
            $query->whereNull('verified_at');
        }

        $penggunaList = $query->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->paginate(10)
            ->withQueryString();

        // Format detail JSON untuk modal pratinjau profil pengguna
        $penggunaDetails = [];
        foreach ($penggunaList as $item) {
            $penggunaDetails[$item->id] = $this->formatUserDetailPayload($item, $faskesName);
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'total' => $penggunaList->total(),
                'data' => $penggunaList->items(),
            ]);
        }

        return view('DashboardAdmin.pengguna.index', [
            'admin' => $admin,
            'adminName' => $adminName,
            'adminEmail' => $adminEmail,
            'adminRole' => $adminRole,
            'faskesName' => $faskesName,
            'tanggalHariIni' => $tanggalHariIni,
            'penggunaList' => $penggunaList,
            'penggunaDetails' => $penggunaDetails,
            'filterSearch' => $search,
            'filterVerifikasi' => $filterVerifikasi,
            'filterStatus' => $filterStatus,
            'activeTab' => $tab,
            'stats' => [
                'total_pengguna' => $totalPengguna,
                'baru_minggu_ini' => $baruMingguIni,
                'terverifikasi_count' => $terverifikasiCount,
                'terverifikasi_pct' => $terverifikasiPct,
                'ibu_hamil_aktif' => $ibuHamilAktifCount,
                'memiliki_balita' => $memilikiBalitaCount,
                'balita_terdaftar' => $balitaTerdaftarCount,
                'menunggu_verifikasi' => $menungguVerifikasiCount,
            ],
        ]);
    }

    /**
     * PBI-056: Tampilkan detail data pengguna untuk pemeriksaan (HTML view)
     * atau kembalikan JSON untuk Modal Pratinjau Cepat.
     */
    public function show(Request $request, int $id): View|JsonResponse|RedirectResponse
    {
        if ($redirect = $this->ensureStaffOrAdmin()) {
            return $redirect;
        }

        /** @var User $admin */
        $admin = Auth::user();
        Carbon::setLocale('id');

        $user = $this->basePenggunaQuery()
            ->with([
                'pasangan',
                'kehamilanAktif.pemeriksaanTerbaru',
                'kehamilans.pemeriksaans.nakes',
                'pemeriksaanKehamilans.kehamilan',
                'pemeriksaanKehamilans.nakes',
                'anaks.riwayatTumbuhKembang',
            ])
            ->findOrFail($id);

        $faskesName = $admin->faskes_name ?: 'Puskesmas Gambir';
        $detail = $this->formatUserDetailPayload($user, $faskesName);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'status' => 'success',
                'data' => $detail,
            ]);
        }

        $riwayatAnc = $user->kehamilans
            ->flatMap(fn ($k) => $k->pemeriksaans)
            ->merge($user->pemeriksaanKehamilans)
            ->unique('id')
            ->sortByDesc(fn ($p) => ($p->tgl_periksa ? $p->tgl_periksa->format('Y-m-d') : '0000-00-00') . '-' . str_pad((string) $p->id, 8, '0', STR_PAD_LEFT))
            ->values();

        return view('DashboardAdmin.pengguna.show', [
            'admin' => $admin,
            'adminName' => $admin->name ?: 'dr. Siti Nurhaliza, Sp.A',
            'adminEmail' => $admin->email,
            'adminRole' => $admin->role_label ?? 'Administrator Faskes',
            'faskesName' => $faskesName,
            'tanggalHariIni' => Carbon::now()->translatedFormat('l, j F Y'),
            'pengguna' => $user,
            'detail' => $detail,
            'riwayatAnc' => $riwayatAnc,
        ]);
    }

    /**
     * Simpan akun pengguna baru secara manual oleh Admin / Tenaga Kesehatan.
     */
    public function store(Request $request): RedirectResponse
    {
        if ($redirect = $this->ensureStaffOrAdmin()) {
            return $redirect;
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'min:3', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'no_telepon' => ['nullable', 'string', 'max:25'],
            'nik' => ['nullable', 'string', 'max:20', 'unique:users,nik'],
            'no_kia' => ['nullable', 'string', 'max:30'],
            'tanggal_lahir' => ['nullable', 'date', 'before:today'],
            'golongan_darah' => ['nullable', 'string', 'max:10'],
            'alamat' => ['nullable', 'string', 'max:500'],
            'kota' => ['nullable', 'string', 'max:100'],
            'kecamatan' => ['nullable', 'string', 'max:100'],
            'kelurahan' => ['nullable', 'string', 'max:100'],
        ], [
            'name.required' => 'Nama lengkap pengguna wajib diisi.',
            'name.min' => 'Nama lengkap minimal 3 karakter.',
            'email.required' => 'Alamat email pengguna wajib diisi.',
            'email.email' => 'Format alamat email tidak valid.',
            'email.unique' => 'Alamat email sudah terdaftar di sistem.',
            'password.required' => 'Kata sandi awal wajib diisi.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'nik.unique' => 'NIK sudah terdaftar pada akun lain.',
        ]);

        $hasNik = !empty($validated['nik']);

        User::create([
            'name' => trim($validated['name']),
            'email' => strtolower(trim($validated['email'])),
            'password' => Hash::make($validated['password']),
            'role' => 'user',
            'status' => 'active',
            'verified_at' => $hasNik ? Carbon::now() : null,
            'verified_by' => $hasNik ? Auth::id() : null,
            'faskes_name' => Auth::user()->faskes_name ?: 'Puskesmas Gambir',
            'no_telepon' => $validated['no_telepon'] ?? null,
            'phone' => $validated['no_telepon'] ?? null,
            'nik' => $hasNik ? trim($validated['nik']) : null,
            'no_kia' => !empty($validated['no_kia']) ? trim($validated['no_kia']) : null,
            'tanggal_lahir' => $validated['tanggal_lahir'] ?? null,
            'golongan_darah' => $validated['golongan_darah'] ?? null,
            'alamat' => $validated['alamat'] ?? null,
            'kota' => $validated['kota'] ?? null,
            'kecamatan' => $validated['kecamatan'] ?? null,
            'kelurahan' => $validated['kelurahan'] ?? null,
        ]);

        return redirect()->route('admin.pengguna.index')
            ->with('success', 'Akun pengguna baru (' . trim($validated['name']) . ') berhasil ditambahkan.');
    }

    /**
     * PBI-057: Verifikasi akun pengguna oleh Tenaga Kesehatan / Admin.
     * Memastikan hak akses admin dan dukungan pembatalan konfirmasi.
     */
    public function verify(Request $request, int $id): RedirectResponse
    {
        if ($redirect = $this->ensureStaffOrAdmin()) {
            return $redirect;
        }

        if ($request->has('confirmed') && !$request->boolean('confirmed')) {
            return redirect()->back()
                ->with('info', 'Verifikasi akun dibatalkan. Data tidak berubah.');
        }

        $target = $this->basePenggunaQuery()->findOrFail($id);

        if ($target->verified_at !== null) {
            return redirect()->back()
                ->with('info', "Akun pengguna {$target->name} sudah terverifikasi sebelumnya.");
        }

        $target->verified_at = Carbon::now();
        $target->verified_by = Auth::id();
        $target->save();

        $this->recordActivitySafely(
            'VERIFIKASI_AKUN',
            "Memverifikasi akun pengguna {$target->name} ({$target->email}).",
            $target,
            ['verified_at' => null],
            ['verified_at' => $target->verified_at?->toDateTimeString(), 'verified_by' => $target->verified_by]
        );

        return redirect()->back()
            ->with('success', "Akun pengguna {$target->name} berhasil diverifikasi.");
    }

    /**
     * PBI-057: Nonaktifkan atau aktifkan kembali akun pengguna.
     */
    public function toggleStatus(Request $request, int $id): RedirectResponse
    {
        if ($redirect = $this->ensureStaffOrAdmin()) {
            return $redirect;
        }

        if ($request->has('confirmed') && !$request->boolean('confirmed')) {
            return redirect()->back()
                ->with('info', 'Perubahan status akun dibatalkan. Data tidak berubah.');
        }

        $target = $this->basePenggunaQuery()->findOrFail($id);
        $currentStatus = $target->status ?? 'active';
        $target->status = ($currentStatus === 'active') ? 'inactive' : 'active';
        $target->save();

        if ($target->status === 'inactive') {
            try {
                if (Schema::hasTable('sessions')) {
                    DB::table('sessions')->where('user_id', $target->id)->delete();
                }
            } catch (\Throwable $e) {
                // Abaikan jika driver session bukan database
            }
        }

        $label = $target->status === 'active' ? 'diaktifkan' : 'dinonaktifkan';

        $this->recordActivitySafely(
            'TOGGLE_STATUS',
            "Akun pengguna {$target->name} ({$target->email}) {$label}.",
            $target,
            ['status' => $currentStatus],
            ['status' => $target->status]
        );

        return redirect()->back()
            ->with('success', "Status akun {$target->name} berhasil {$label}.");
    }

    /**
     * PBI-057: Hapus akun pengguna secara permanen.
     */
    public function destroy(Request $request, int $id): RedirectResponse
    {
        if ($redirect = $this->ensureStaffOrAdmin()) {
            return $redirect;
        }

        if ($request->has('confirmed') && !$request->boolean('confirmed')) {
            return redirect()->back()
                ->with('info', 'Penghapusan akun dibatalkan. Data tidak berubah.');
        }

        $target = $this->basePenggunaQuery()->findOrFail($id);
        $nama = $target->name;

        $this->recordActivitySafely(
            'HAPUS_AKUN',
            "Menghapus akun pengguna {$target->name} ({$target->email}).",
            $target,
            ['name' => $target->name, 'email' => $target->email, 'status' => $target->status],
            null
        );

        $target->delete();

        return redirect()->route('admin.pengguna.index')
            ->with('success', "Akun pengguna {$nama} berhasil dihapus.");
    }

    /**
     * Catat log aktivitas admin tanpa menggagalkan proses utama bila tabel belum tersedia.
     */
    protected function recordActivitySafely(
        string $action,
        string $description,
        ?User $targetUser = null,
        ?array $oldValues = null,
        ?array $newValues = null
    ): void {
        try {
            if (Schema::hasTable('admin_activity_logs')) {
                AdminActivityLog::record($action, $description, $targetUser, $oldValues, $newValues);
            }
        } catch (\Throwable $e) {
            // Silently ignore audit log errors in constrained environments
        }
    }

    /**
     * Ekspor daftar akun pengguna ke format XLS / CSV yang dapat dibuka Excel.
     */
    public function exportXls(Request $request)
    {
        if ($redirect = $this->ensureStaffOrAdmin()) {
            return $redirect;
        }

        $query = $this->basePenggunaQuery()->with(['kehamilanAktif', 'anaks']);
        $search = trim((string) ($request->input('search') ?? $request->input('q') ?? ''));
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                  ->orWhere('email', 'like', "%{$search}%")
                  ->orWhere('nik', 'like', "%{$search}%");
            });
        }

        $users = $query->orderBy('created_at', 'desc')->get();
        $filename = 'data-pengguna-nutrigrow-' . date('Y-m-d') . '.xls';

        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $callback = function () use ($users) {
            echo "<table border='1'>";
            echo "<tr>
                <th>No</th>
                <th>Nama Pengguna</th>
                <th>Email</th>
                <th>NIK</th>
                <th>No. Telepon / WA</th>
                <th>Status Verifikasi</th>
                <th>Status Akun</th>
                <th>Alamat</th>
                <th>Terdaftar</th>
            </tr>";
            foreach ($users as $idx => $u) {
                $verifikasi = $u->verified_at !== null ? 'Terverifikasi Faskes' : 'Menunggu Verifikasi';
                $statusAkun = ($u->status ?? 'active') === 'active' ? 'Aktif' : 'Nonaktif';
                $telp = $u->no_telepon ?: ($u->phone ?: '-');
                echo '<tr>'
                    . '<td>' . ($idx + 1) . '</td>'
                    . '<td>' . e($u->name) . '</td>'
                    . '<td>' . e($u->email) . '</td>'
                    . '<td>' . e($u->nik ?: '-') . '</td>'
                    . '<td>' . e($telp) . '</td>'
                    . '<td>' . $verifikasi . '</td>'
                    . '<td>' . $statusAkun . '</td>'
                    . '<td>' . e($u->alamat ?: '-') . '</td>'
                    . '<td>' . ($u->created_at ? $u->created_at->format('d/m/Y H:i') : '-') . '</td>'
                    . '</tr>';
            }
            echo '</table>';
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Format payload lengkap untuk modal detail profil pasien/pengguna.
     */
    protected function formatUserDetailPayload(User $item, string $defaultFaskes): array
    {
        Carbon::setLocale('id');

        $hasKehamilanAktif = $item->kehamilanAktif !== null;
        $anakCount = $item->anaks->count();
        $isTerverifikasi = $item->verified_at !== null;

        // Tentukan kategori label
        if ($hasKehamilanAktif && $anakCount > 0) {
            $kategoriLabel = 'Ibu Hamil & Balita';
        } elseif ($hasKehamilanAktif) {
            $kategoriLabel = 'Ibu Hamil';
        } elseif ($anakCount > 0) {
            $kategoriLabel = $anakCount > 1 ? "Ibu {$anakCount} Anak" : 'Ibu Balita';
        } else {
            $kategoriLabel = 'Pengguna Terdaftar';
        }

        // Format alamat lengkap
        $alamatParts = array_filter([
            $item->alamat,
            $item->kelurahan ? 'Kel. ' . $item->kelurahan : null,
            $item->kecamatan ? 'Kec. ' . $item->kecamatan : null,
            $item->kota,
        ]);
        $alamatLengkap = !empty($alamatParts) ? implode(', ', $alamatParts) : '-';

        // Format tanggal lahir
        $ttlDisplay = '-';
        if ($item->tanggal_lahir) {
            $usia = Carbon::parse($item->tanggal_lahir)->age;
            $tglStr = Carbon::parse($item->tanggal_lahir)->translatedFormat('d F Y');
            $ttlDisplay = "{$tglStr} ({$usia} Thn)";
        }

        // Data Pasangan
        $pasanganData = null;
        if ($item->pasangan) {
            $pasanganData = [
                'nama' => $item->pasangan->nama_lengkap ?: ($item->pasangan->nama ?: '-'),
                'nik' => $item->pasangan->nik ?: '-',
                'no_hp' => $item->pasangan->no_telepon ?: '-',
                'pekerjaan' => $item->pasangan->pekerjaan ?: '-',
            ];
        }

        // Data Kehamilan Aktif & Ringkasan Pemeriksaan ANC
        $kehamilanData = null;
        if ($item->kehamilanAktif) {
            $k = $item->kehamilanAktif;
            $pemeriksaan = $k->pemeriksaanTerbaru;
            $usiaMinggu = $k->usia_minggu ?? null;
            if ($usiaMinggu === null && $k->hpht) {
                $usiaMinggu = (int) floor(Carbon::parse($k->hpht)->diffInDays(Carbon::now()) / 7);
            }
            $trimester = $pemeriksaan?->trimester ?? ($usiaMinggu !== null ? ($usiaMinggu <= 13 ? 1 : ($usiaMinggu <= 27 ? 2 : 3)) : null);

            $kehamilanData = [
                'id' => $k->id,
                'gravida' => $k->gravida ?: 'G1P0A0',
                'gestasi' => $usiaMinggu !== null ? "{$usiaMinggu} Minggu" : '-',
                'trimester' => $trimester ? "Trimester {$trimester}" : '-',
                'hpht' => $k->hpht ? Carbon::parse($k->hpht)->translatedFormat('d F Y') : '-',
                'hpl' => $k->hpl ? Carbon::parse($k->hpl)->translatedFormat('d M Y') : '-',
                'kunjungan_terakhir' => $pemeriksaan && $pemeriksaan->tgl_periksa
                    ? Carbon::parse($pemeriksaan->tgl_periksa)->translatedFormat('d M Y')
                    : 'Belum ada ANC',
                'jadwal_kontrol' => $pemeriksaan && $pemeriksaan->tgl_kontrol_berikutnya
                    ? Carbon::parse($pemeriksaan->tgl_kontrol_berikutnya)->translatedFormat('d M Y')
                    : '-',
                'bb_terakhir' => $pemeriksaan && $pemeriksaan->berat_badan
                    ? number_format((float) $pemeriksaan->berat_badan, 1) . ' kg'
                    : '-',
                'tekanan_darah_terakhir' => $pemeriksaan && $pemeriksaan->tekanan_darah
                    ? $pemeriksaan->tekanan_darah . ' mmHg'
                    : '-',
                'lila_terakhir' => $pemeriksaan && $pemeriksaan->lila
                    ? number_format((float) $pemeriksaan->lila, 1) . ' cm'
                    : '-',
                'hb_terakhir' => $pemeriksaan && $pemeriksaan->hb
                    ? number_format((float) $pemeriksaan->hb, 1) . ' g/dL'
                    : '-',
                'risiko_label' => $pemeriksaan && $pemeriksaan->kesimpulan_risiko && strtolower($pemeriksaan->kesimpulan_risiko) !== 'normal'
                    ? $pemeriksaan->kesimpulan_risiko
                    : null,
            ];
        }

        // Data Anak & Balita beserta Ringkasan Pengukuran Terbaru
        $anakList = [];
        $totalPengukuranCount = 0;
        foreach ($item->anaks as $anak) {
            $riwayatCount = $anak->riwayatTumbuhKembang->count();
            $totalPengukuranCount += $riwayatCount;
            $riwayatTerbaru = $anak->riwayatTumbuhKembang->first();
            $anakWords = preg_split('/\s+/', trim($anak->nama ?? 'A'));
            $anakInisial = '';
            foreach (array_slice($anakWords, 0, 2) as $w) {
                $anakInisial .= mb_strtoupper(mb_substr($w, 0, 1));
            }

            $jk = match (strtolower((string) $anak->jenis_kelamin)) {
                'l', 'laki-laki', 'male' => 'Laki-laki',
                'p', 'perempuan', 'female' => 'Perempuan',
                default => $anak->jenis_kelamin ?: '-',
            };

            $anakList[] = [
                'id' => $anak->id,
                'nama' => $anak->nama,
                'inisial' => $anakInisial ?: 'A',
                'jenis_kelamin' => $jk,
                'tanggal_lahir' => $anak->tanggal_lahir ? Carbon::parse($anak->tanggal_lahir)->translatedFormat('d M Y') : '-',
                'usia' => $anak->usia_bulan > 0 ? "{$anak->usia_bulan} Bulan" : $anak->usia_formatted,
                'nik' => $anak->nik ?: '-',
                'bb' => $riwayatTerbaru && $riwayatTerbaru->berat_badan
                    ? number_format($riwayatTerbaru->berat_badan, 1) . ' kg'
                    : ($anak->berat_lahir ? number_format((float) $anak->berat_lahir, 1) . ' kg' : '-'),
                'tb' => $riwayatTerbaru && $riwayatTerbaru->tinggi_badan
                    ? number_format($riwayatTerbaru->tinggi_badan, 1) . ' cm'
                    : ($anak->panjang_lahir ? number_format((float) $anak->panjang_lahir, 1) . ' cm' : '-'),
                'status_gizi' => $riwayatTerbaru && $riwayatTerbaru->status_pertumbuhan
                    ? $riwayatTerbaru->status_pertumbuhan
                    : ($anak->status_gizi ?: 'Belum diukur'),
                'tanggal_ukur_terakhir' => $riwayatTerbaru && $riwayatTerbaru->tanggal_pemeriksaan
                    ? Carbon::parse($riwayatTerbaru->tanggal_pemeriksaan)->translatedFormat('d M Y')
                    : 'Belum pernah diukur',
                'riwayat_count' => $riwayatCount,
            ];
        }

        $totalAncCount = $item->kehamilans
            ->flatMap(fn ($k) => $k->pemeriksaans)
            ->merge($item->pemeriksaanKehamilans)
            ->unique('id')
            ->count();

        return [
            'id' => $item->id,
            'name' => $item->name,
            'email' => $item->email,
            'inisial' => $item->inisial,
            'kategori_label' => $kategoriLabel,
            'faskes_name' => $item->faskes_name ?: $defaultFaskes,
            'is_terverifikasi' => $isTerverifikasi,
            'status_verifikasi' => $isTerverifikasi ? 'Terverifikasi Faskes' : 'Menunggu Verifikasi',
            'status_akun' => ($item->status ?? 'active') === 'active' ? 'Aktif' : 'Nonaktif',
            'no_kia' => $item->no_kia ?: ('KIA-' . date('Y') . '-' . str_pad((string) $item->id, 5, '0', STR_PAD_LEFT)),
            'nik' => $item->nik ?: '-',
            'ttl' => $ttlDisplay,
            'golongan_darah' => $item->golongan_darah ?: '-',
            'telepon' => $item->no_telepon ?: ($item->phone ?: '-'),
            'alamat' => $alamatLengkap,
            'pasangan' => $pasanganData,
            'kehamilan_aktif' => $kehamilanData,
            'anaks' => $anakList,
            'total_anc_count' => $totalAncCount,
            'total_pengukuran_count' => $totalPengukuranCount,
            'terdaftar_pada' => $item->created_at ? Carbon::parse($item->created_at)->translatedFormat('d F Y, H:i') . ' WIB' : '-',
            'diperbarui_pada' => $item->updated_at ? Carbon::parse($item->updated_at)->translatedFormat('d F Y, H:i') . ' WIB' : '-',
        ];
    }
}
