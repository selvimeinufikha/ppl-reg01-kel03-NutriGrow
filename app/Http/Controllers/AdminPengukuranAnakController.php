<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\FasilitasKesehatan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\PengingatAnakService;
use App\Services\StatusGiziCalculator;
use App\Services\StuntingRiskCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminPengukuranAnakController extends Controller
{
    /**
     * Menampilkan halaman input dan daftar hasil pengukuran anak (PBI-016 / F-06).
     * Aktor: Tenaga Kesehatan (Admin)
     */
    public function index(Request $request)
    {
        // Data Tenaga Kesehatan / Admin yang login
        $user = Auth::user();
        $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $adminName = $user ? $user->name : 'dr. Siti Nurhaliza, Sp.A';
        $adminEmail = $user ? $user->email : 'admin@nutrigrow.id';
        $adminRole = $isSuperAdmin ? 'Super Administrator' : (($user && $user->role === 'nakes') ? 'Tenaga Kesehatan (Bidan/Dokter)' : 'Administrator Faskes');
        $faskesName = ($user && $user->faskes_name) ? $user->faskes_name : 'Posyandu Mawar 1 & Puskesmas Sejahtera';
        $nipStr = ($user && $user->nip_str) ? $user->nip_str : 'STR-19880412-2023-019';

        Carbon::setLocale('id');
        $now = Carbon::now();
        $tanggalHariIni = $now->translatedFormat('l, j F Y');

        // 1. Ambil seluruh data pengguna (orang tua / wali) dan anak-anaknya
        $usersWithChildren = User::where('role', 'user')
            ->with('anaks')
            ->get();

        // 2. Ambil seluruh daftar anak untuk dropdown modal
        $allAnaks = Anak::with('user')->orderBy('nama', 'asc')->get();

        // Opsi Periode & Posyandu Riil
        $bulanOptions = [
            ['val' => 'all', 'label' => 'Semua Periode'],
            ['val' => $now->format('Y-m'), 'label' => 'Bulan Ini: ' . $now->translatedFormat('F Y')],
            ['val' => $now->copy()->subMonth()->format('Y-m'), 'label' => 'Bulan Lalu: ' . $now->copy()->subMonth()->translatedFormat('F Y')],
            ['val' => $now->copy()->subMonths(2)->format('Y-m'), 'label' => $now->copy()->subMonths(2)->translatedFormat('F Y')],
        ];
        $bulanFilter = $request->input('bulan', 'all');

        $posyanduList = FasilitasKesehatan::where('jenis', 'posyandu')
            ->orderBy('nama_fasilitas', 'asc')
            ->get();
        $posyanduFilter = $request->input('posyandu', 'all');

        // 3. Query daftar riwayat pengukuran dengan Filter & Search
        $query = RiwayatTumbuhKembang::with(['anak.user', 'nakes'])
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->orderBy('id', 'desc');

        if ($bulanFilter && $bulanFilter !== 'all' && preg_match('/^\d{4}-\d{2}$/', $bulanFilter)) {
            [$yr, $mo] = explode('-', $bulanFilter);
            $query->whereYear('tanggal_pemeriksaan', (int) $yr)
                  ->whereMonth('tanggal_pemeriksaan', (int) $mo);
        }

        if ($posyanduFilter && $posyanduFilter !== 'all') {
            $query->where('faskes_pemeriksa', 'like', "%{$posyanduFilter}%");
        }

        // Filter Pencarian
        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->whereHas('anak', function($qa) use ($search) {
                    $qa->where('nama', 'like', "%{$search}%")
                       ->orWhere('nik', 'like', "%{$search}%")
                       ->orWhereHas('user', function($qu) use ($search) {
                           $qu->where('name', 'like', "%{$search}%");
                       });
                })->orWhere('status_pertumbuhan', 'like', "%{$search}%")
                  ->orWhere('catatan_klinis', 'like', "%{$search}%");
            });
        }

        // Filter Tab Kategori (Pill Badges)
        $tab = $request->input('tab', 'semua');
        if ($tab === 'normal') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Normal%')
                  ->orWhere('status_pertumbuhan', 'like', '%Baik%')
                  ->orWhere('status_type', 'normal');
            });
        } elseif ($tab === 'stunting') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Stunting%')
                  ->orWhere('status_pertumbuhan', 'like', '%Stunted%')
                  ->orWhere('status_pertumbuhan', 'like', '%Pendek%')
                  ->orWhere('status_type', 'danger');
            });
        } elseif ($tab === 'faltering') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Faltering%')
                  ->orWhere('status_pertumbuhan', 'like', '%Tidak Naik%')
                  ->orWhere('status_pertumbuhan', 'like', '%Tetap%');
            });
        } elseif ($tab === 'kurang') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Kurang%')
                  ->orWhere('status_pertumbuhan', 'like', '%Wasting%');
            });
        } elseif ($tab === 'lebih') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Lebih%')
                  ->orWhere('status_pertumbuhan', 'like', '%Gemuk%')
                  ->orWhere('status_pertumbuhan', 'like', '%Obesitas%');
            });
        }

        // Filter Spesifik Anak atau Pengguna / Orang Tua (PBI-056)
        $filterAnakId = $request->query('filter_anak');
        $filterUserId = $request->query('user_id');
        $preselectAnakId = $request->query('anak_id') ?: $filterAnakId;
        $selectedFilterInfo = null;

        if ($filterAnakId) {
            $query->where('anak_id', $filterAnakId);
            $anakObj = Anak::with('user')->find($filterAnakId);
            if ($anakObj) {
                $selectedFilterInfo = [
                    'type' => 'anak',
                    'user_id' => $anakObj->user_id,
                    'nama' => $anakObj->nama,
                    'sub' => 'Ibu/Wali: ' . ($anakObj->user ? $anakObj->user->name : '-'),
                ];
            }
        } elseif ($filterUserId) {
            $query->whereHas('anak', function ($qa) use ($filterUserId) {
                $qa->where('user_id', $filterUserId);
            });
            $userObj = User::find($filterUserId);
            if ($userObj) {
                $selectedFilterInfo = [
                    'type' => 'user',
                    'user_id' => $userObj->id,
                    'nama' => $userObj->name,
                    'sub' => 'Seluruh Anak / Balita Terdaftar',
                ];
            }
        }

        $riwayats = $query->get()->map(function ($row) use ($user) {
            $row->setAttribute('can_modify', $row->canBeModifiedBy($user));
            $row->setAttribute('faskes_label', $row->faskes_label);
            return $row;
        });

        // Kelompokkan per Anak dan muat seluruh riwayat pemeriksaan sebelumnya untuk setiap Anak
        $anakIds = $riwayats->pluck('anak_id')->unique()->values();
        $allHistoryByAnak = RiwayatTumbuhKembang::with(['anak.user', 'nakes'])
            ->whereIn('anak_id', $anakIds)
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn ($row) => $this->enrichRiwayatRow($row, $user, $adminName))
            ->groupBy('anak_id');

        $anakGroups = $riwayats->groupBy('anak_id')->map(function ($filteredRows, $anakId) use ($allHistoryByAnak) {
            $allVisits = $allHistoryByAnak->get($anakId, $filteredRows);
            $latest = $allVisits->first() ?: $filteredRows->first();
            $faskesNames = $allVisits->pluck('faskes_label')->filter(fn ($v) => $v && $v !== '-')->unique()->values();

            return [
                'anak_id' => $anakId,
                'anak' => $latest->anak,
                'latest' => $latest,
                'total_ukur' => $allVisits->count(),
                'posyandu_list' => $faskesNames,
                'visits_payload' => $allVisits->pluck('payload_json')->values(),
            ];
        })->values();

        // Hitung statistik riil dari basis data untuk metric cards & badges
        $totalPengukuran = RiwayatTumbuhKembang::count();
        $totalAnakDipantau = $allAnaks->count();
        $statusNormalCount = RiwayatTumbuhKembang::where('status_type', 'normal')->count();
        $statusPerluPantauanCount = RiwayatTumbuhKembang::where('status_type', '!=', 'normal')->count();

        $bulanIniCount = RiwayatTumbuhKembang::whereMonth('tanggal_pemeriksaan', $now->month)
            ->whereYear('tanggal_pemeriksaan', $now->year)
            ->count();
        $prevMonth = $now->copy()->subMonth();
        $prevBulanCount = RiwayatTumbuhKembang::whereMonth('tanggal_pemeriksaan', $prevMonth->month)
            ->whereYear('tanggal_pemeriksaan', $prevMonth->year)
            ->count();

        if ($prevBulanCount > 0) {
            $diffPct = round((($bulanIniCount - $prevBulanCount) / $prevBulanCount) * 100, 1);
            $growthText = ($diffPct >= 0 ? '+' : '') . $diffPct . '%';
        } else {
            $growthText = $bulanIniCount > 0 ? "+{$bulanIniCount} pengukuran" : '0 pengukuran';
        }

        $countNormal = RiwayatTumbuhKembang::where(function ($q) {
            $q->where('status_pertumbuhan', 'like', '%Normal%')
              ->orWhere('status_pertumbuhan', 'like', '%Baik%')
              ->orWhere('status_type', 'normal');
        })->count();

        $countStunting = RiwayatTumbuhKembang::where(function ($q) {
            $q->where('status_pertumbuhan', 'like', '%Stunting%')
              ->orWhere('status_pertumbuhan', 'like', '%Stunted%')
              ->orWhere('status_pertumbuhan', 'like', '%Pendek%')
              ->orWhere('status_type', 'danger');
        })->count();

        $countFaltering = RiwayatTumbuhKembang::where(function ($q) {
            $q->where('status_pertumbuhan', 'like', '%Faltering%')
              ->orWhere('status_pertumbuhan', 'like', '%Tidak Naik%')
              ->orWhere('status_pertumbuhan', 'like', '%Tetap%');
        })->count();

        $countKurang = RiwayatTumbuhKembang::where(function ($q) {
            $q->where('status_pertumbuhan', 'like', '%Kurang%')
              ->orWhere('status_pertumbuhan', 'like', '%Wasting%');
        })->count();

        $countLebih = RiwayatTumbuhKembang::where(function ($q) {
            $q->where('status_pertumbuhan', 'like', '%Lebih%')
              ->orWhere('status_pertumbuhan', 'like', '%Gemuk%')
              ->orWhere('status_pertumbuhan', 'like', '%Obesitas%');
        })->count();

        $posyanduAktifCount = FasilitasKesehatan::where('jenis', 'posyandu')
            ->where('status', 'aktif')
            ->count();

        $prevalensiStunting = $totalPengukuran > 0
            ? round(($countStunting / $totalPengukuran) * 100, 1) . '%'
            : '0%';

        // Anak yang sudah terdaftar dan belum diukur bulan ini
        $anakSudahUkurBulanIni = RiwayatTumbuhKembang::whereMonth('tanggal_pemeriksaan', $now->month)
            ->whereYear('tanggal_pemeriksaan', $now->year)
            ->distinct('anak_id')
            ->count('anak_id');
        $jadwalTimbangCount = max(0, $totalAnakDipantau - $anakSudahUkurBulanIni);

        $metrics = [
            'total_bulan_ini' => (string) $bulanIniCount,
            'growth_text' => $growthText,
            'growth_note' => 'dari bulan ' . $prevMonth->translatedFormat('F Y') . " (Total: {$totalPengukuran})",
            'jadwal_posyandu' => (string) $jadwalTimbangCount,
            'posyandu_count' => (string) $posyanduAktifCount,
            'perhatian_stunting' => (string) $countStunting,
            'stunting_prevalensi' => $prevalensiStunting,
            'gizi_kurang_faltering' => (string) ($countFaltering + $countKurang),
            'count_semua' => (string) $totalPengukuran,
            'count_normal' => (string) $countNormal,
            'count_stunting' => (string) $countStunting,
            'count_faltering' => (string) $countFaltering,
            'count_kurang' => (string) $countKurang,
            'count_lebih' => (string) $countLebih,
        ];

        return view('DashboardAdmin.pengukuran-anak', compact(
            'adminName',
            'adminEmail',
            'adminRole',
            'faskesName',
            'nipStr',
            'tanggalHariIni',
            'usersWithChildren',
            'allAnaks',
            'riwayats',
            'anakGroups',
            'totalPengukuran',
            'totalAnakDipantau',
            'statusNormalCount',
            'statusPerluPantauanCount',
            'filterAnakId',
            'filterUserId',
            'preselectAnakId',
            'selectedFilterInfo',
            'tab',
            'metrics',
            'bulanOptions',
            'bulanFilter',
            'posyanduList',
            'posyanduFilter'
        ));
    }

    /**
     * Halaman Khusus Riwayat Pengukuran Tumbuh Kembang per Anak (Halaman Terpisah).
     * URL: /admin/pengukuran-anak/riwayat/{anakId}
     */
    public function riwayat(int $anakId)
    {
        $user = Auth::user();
        $isSuperAdmin = $user && method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $adminName = $user ? $user->name : 'Tenaga Kesehatan';
        $adminEmail = $user ? $user->email : 'admin@nutrigrow.id';
        $adminRole = $isSuperAdmin ? 'Super Administrator' : (($user && $user->role === 'nakes') ? 'Tenaga Kesehatan (Bidan/Dokter)' : 'Administrator Faskes');
        $faskesName = ($user && $user->faskes_name) ? $user->faskes_name : 'Posyandu';
        $nipStr = ($user && $user->nip_str) ? $user->nip_str : '-';

        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $anak = Anak::with('user')->findOrFail($anakId);
        $ibu = $anak->user;

        $visits = RiwayatTumbuhKembang::with(['anak.user', 'nakes'])
            ->where('anak_id', $anakId)
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(fn ($row) => $this->enrichRiwayatRow($row, $user, $adminName));

        $visitsPayload = $visits->pluck('payload_json')->values();
        $posyanduList = $visits->pluck('faskes_label')->filter(fn ($v) => $v && $v !== '-')->unique()->values();

        return view('DashboardAdmin.pengukuran-anak-riwayat', compact(
            'adminName',
            'adminEmail',
            'adminRole',
            'faskesName',
            'nipStr',
            'tanggalHariIni',
            'isSuperAdmin',
            'anak',
            'ibu',
            'visits',
            'visitsPayload',
            'posyanduList'
        ));
    }

    /**
     * Bentuk payload lengkap untuk baris riwayat pengukuran anak.
     */
    private function enrichRiwayatRow(RiwayatTumbuhKembang $row, ?User $user, string $adminName): RiwayatTumbuhKembang
    {
        $row->setAttribute('can_modify', $row->canBeModifiedBy($user));
        $row->setAttribute('faskes_label', $row->faskes_label);
        $anak = $row->anak;
        $ibu = $anak ? $anak->user : null;
        $usiaBln = (int) $row->usia_bulan;
        $thn = floor($usiaBln / 12);
        $sisaBln = $usiaBln % 12;

        $row->setAttribute('payload_json', [
            'id' => $row->id,
            'anak_id' => $row->anak_id,
            'nama_anak' => $anak ? $anak->nama : 'Anak',
            'gender' => $anak ? $anak->jenis_kelamin : 'Laki-Laki',
            'nik' => $anak ? ($anak->nik ?? '-') : '-',
            'nama_ibu' => $ibu ? $ibu->name : 'Ibu / Wali',
            'tanggal_lahir' => $anak && $anak->tanggal_lahir ? $anak->tanggal_lahir->format('Y-m-d') : '',
            'tanggal_pemeriksaan' => $row->tanggal_pemeriksaan ? Carbon::parse($row->tanggal_pemeriksaan)->format('Y-m-d') : '',
            'tanggal_pemeriksaan_formatted' => $row->tanggal_pemeriksaan ? Carbon::parse($row->tanggal_pemeriksaan)->translatedFormat('d M Y') : '-',
            'usia_bulan' => $usiaBln,
            'usia_formatted' => "{$usiaBln} bln ({$thn} thn {$sisaBln} bln)",
            'berat_badan' => $row->berat_badan,
            'tinggi_badan' => $row->tinggi_badan,
            'lingkar_kepala' => $row->lingkar_kepala,
            'lingkar_lengan_atas' => $row->lingkar_lengan_atas,
            'status_pertumbuhan' => $row->status_pertumbuhan,
            'status_type' => $row->status_type,
            'z_score_bb_u' => $row->z_score_bb_u,
            'z_score_tb_u' => $row->z_score_tb_u,
            'catatan_klinis' => $row->catatan_klinis,
            'tgl_kontrol_berikutnya' => $row->tgl_kontrol_berikutnya ? Carbon::parse($row->tgl_kontrol_berikutnya)->format('Y-m-d') : '',
            'waktu_kontrol_berikutnya' => $row->waktu_kontrol_berikutnya ?: '08:00',
            'jenis_layanan_berikutnya' => $row->jenis_layanan_berikutnya ?: 'Penimbangan & Imunisasi',
            'rencana_imunisasi' => $row->rencana_imunisasi ?? '',
            'nama_nakes' => $row->nama_nakes ?: ($row->nakes?->name ?? $adminName),
            'faskes_pemeriksa' => $row->faskes_label,
            'can_modify' => $row->canBeModifiedBy($user),
            'delete_url' => route('admin.pengukuran.destroy', $row->id),
        ]);

        return $row;
    }

    /**
     * Dinonaktifkan: Data tumbuh kembang menggunakan data riil dari database tanpa auto-seeding dummy.
     */
    protected function ensureDemoAnakData(): void
    {
        // Sengaja dikosongkan agar data dummy tidak dibuat ulang secara otomatis.
    }

    /**
     * PBI-018: Ambil data riwayat pengukuran untuk modal edit (JSON).
     */
    public function edit($id)
    {
        $riwayat = RiwayatTumbuhKembang::with(['anak', 'nakes'])->findOrFail($id);
        if (!$riwayat->canBeModifiedBy(Auth::user())) {
            $ownerFaskes = $riwayat->faskes_label !== '-' ? $riwayat->faskes_label : 'Posyandu pencatat';
            return response()->json([
                'success' => false,
                'message' => "Akses ditolak. Data pengukuran ini dicatat oleh {$ownerFaskes}. Anda hanya dapat melihat detail.",
            ], 403);
        }

        return response()->json($riwayat);
    }

    /**
     * PBI-018: Simpan perubahan hasil pengukuran yang diedit.
     * Acceptance Criteria #2: Setelah diubah, status gizi, grafik, dan penilaian risiko ikut terbaru.
     */
    public function update(Request $request, $id)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.pengukuran.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk rekam data tumbuh kembang anak. Pengubahan data antropometri merupakan wewenang Tenaga Kesehatan.',
            ]);
        }

        $riwayat = RiwayatTumbuhKembang::with(['anak', 'nakes'])->findOrFail($id);
        if (!$riwayat->canBeModifiedBy(Auth::user())) {
            $ownerFaskes = $riwayat->faskes_label !== '-' ? $riwayat->faskes_label : 'Posyandu pencatat';
            return redirect()->route('admin.pengukuran.index')->withErrors([
                'error' => "Akses ditolak. Data pengukuran ini dicatat oleh {$ownerFaskes}. Hanya tenaga kesehatan dari {$ownerFaskes} yang dapat mengubahnya.",
            ]);
        }

        $anak    = $riwayat->anak;

        // Validasi — sama dengan store()
        $validated = $request->validate([
            'tanggal_pemeriksaan' => ['required', 'date', 'before_or_equal:today'],
            'berat_badan'         => ['required', 'numeric', 'min:1.5', 'max:40.0'],
            'tinggi_badan'        => ['required', 'numeric', 'min:30.0', 'max:150.0'],
            'lingkar_kepala'      => ['nullable', 'numeric', 'min:20.0', 'max:65.0'],
            'lingkar_lengan_atas' => ['nullable', 'numeric', 'min:7.0', 'max:30.0'],
            'kpsp_status'         => ['nullable', 'string', 'max:255'],
            'imunisasi'           => ['nullable', 'string', 'max:255'],
            'vitamin_a'           => ['nullable', 'string', 'max:255'],
            'obat_cacing'         => ['nullable', 'string', 'max:255'],
            'catatan_klinis'      => ['nullable', 'string', 'max:1000'],
            'tgl_kontrol_berikutnya' => ['nullable', 'date', 'after_or_equal:tanggal_pemeriksaan'],
            'waktu_kontrol_berikutnya' => ['nullable', 'date_format:H:i'],
            'jenis_layanan_berikutnya' => ['nullable', 'string', 'max:100'],
            'rencana_imunisasi'   => ['nullable', 'string', 'max:255'],
            'nama_nakes'          => ['nullable', 'string', 'max:255'],
            'faskes_pemeriksa'    => ['nullable', 'string', 'max:255'],
        ], [
            'tanggal_pemeriksaan.required'    => 'Tanggal pengukuran wajib diisi.',
            'tanggal_pemeriksaan.before_or_equal' => 'Tanggal pengukuran tidak boleh melebihi hari ini.',
            'berat_badan.required' => 'Berat badan (BB) wajib diisi.',
            'berat_badan.min'      => 'Nilai tidak wajar: Berat badan balita tidak boleh kurang dari 1.5 kg.',
            'berat_badan.max'      => 'Nilai tidak wajar: Berat badan balita tidak boleh melebihi 40.0 kg.',
            'tinggi_badan.required'=> 'Tinggi/panjang badan (TB) wajib diisi.',
            'tinggi_badan.min'     => 'Nilai tidak wajar: Tinggi badan balita tidak boleh kurang dari 30.0 cm.',
            'tinggi_badan.max'     => 'Nilai tidak wajar: Tinggi badan balita tidak boleh melebihi 150.0 cm.',
        ]);

        // Hitung ulang umur & status gizi (PBI-017 / PBI-018 AC #2)
        $umurData  = StatusGiziCalculator::hitungUmur(
            $anak->tanggal_lahir->format('Y-m-d'),
            $validated['tanggal_pemeriksaan']
        );
        $usiaBulan = $umurData['bulan'];

        $bb = (float) $validated['berat_badan'];
        $tb = (float) $validated['tinggi_badan'];

        $giziData = StatusGiziCalculator::hitungStatusGizi(
            $usiaBulan,
            $bb,
            $tb,
            $anak->jenis_kelamin
        );

        $zScoreBBU         = $giziData['z_score_bb_u'] . ' (' . $giziData['status_bb_u'] . ')';
        $zScoreTBU         = $giziData['z_score_tb_u'] . ' (' . $giziData['status_tb_u'] . ')';
        $zScoreBBTB        = $giziData['z_score_bb_u'];
        $statusPertumbuhan = $giziData['status_pertumbuhan'];
        $statusType        = $giziData['status_type'];

        // Pertahankan unit posyandu/faskes pencatat awal agar kepemilikan tidak berubah saat diedit
        $namaNakes = $riwayat->nama_nakes ?: (!empty($validated['nama_nakes']) ? $validated['nama_nakes'] : (Auth::check() ? Auth::user()->name : 'Tenaga Kesehatan'));
        $faskes    = $riwayat->faskes_pemeriksa ?: (!empty($validated['faskes_pemeriksa']) ? $validated['faskes_pemeriksa'] : (Auth::check() && Auth::user()->faskes_name ? Auth::user()->faskes_name : 'Posyandu'));

        // Update rekam medis
        $riwayat->update([
            'tanggal_pemeriksaan' => $validated['tanggal_pemeriksaan'],
            'usia_bulan'          => $usiaBulan,
            'berat_badan'         => $bb,
            'tinggi_badan'        => $tb,
            'lingkar_kepala'      => $validated['lingkar_kepala'] ?? null,
            'lingkar_lengan_atas' => $validated['lingkar_lengan_atas'] ?? null,
            'z_score_bb_u'        => $zScoreBBU,
            'z_score_tb_u'        => $zScoreTBU,
            'z_score_bb_tb'       => $zScoreBBTB,
            'status_pertumbuhan'  => $statusPertumbuhan,
            'status_type'         => $statusType,
            'catatan_klinis'      => $validated['catatan_klinis'] ?? $giziData['rekomendasi'],
            'tgl_kontrol_berikutnya' => $validated['tgl_kontrol_berikutnya'] ?? null,
            'waktu_kontrol_berikutnya' => $validated['waktu_kontrol_berikutnya'] ?? (!empty($validated['tgl_kontrol_berikutnya']) ? '08:00' : null),
            'jenis_layanan_berikutnya' => $validated['jenis_layanan_berikutnya'] ?? (!empty($validated['tgl_kontrol_berikutnya']) ? 'Penimbangan & Imunisasi' : null),
            'rencana_imunisasi'   => $validated['rencana_imunisasi'] ?? null,
            'nama_nakes'          => $namaNakes,
            'faskes_pemeriksa'    => $faskes,
            'kpsp_status'         => $validated['kpsp_status'] ?? 'Sesuai Umur',
            'imunisasi'           => $validated['imunisasi'] ?? 'Sesuai Jadwal Usia',
            'vitamin_a'           => $validated['vitamin_a'] ?? '-',
            'obat_cacing'         => $validated['obat_cacing'] ?? '-',
        ]);

        // Sinkronkan pengingat penimbangan & imunisasi anak jika ada jadwal kontrol berikutnya
        $pengingatAnakService = app(PengingatAnakService::class);
        $pengingatAnakService->sinkronisasiUntukPengukuran($riwayat);
        if ($anak->user_id) {
            $pengingatAnakService->kirimPengingatJatuhTempo(null, $anak->user_id);
        }

        // PBI-018 AC #2: Perbarui status gizi anak dari catatan terbaru
        $latestRiwayat = RiwayatTumbuhKembang::where('anak_id', $anak->id)
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->first();
        if ($latestRiwayat && Schema::hasColumn('anaks', 'status_gizi')) {
            $anak->update(['status_gizi' => $latestRiwayat->status_pertumbuhan]);
        }

        // PBI-048: Picu notifikasi peringatan risiko stunting bila sedang/tinggi
        $assessment = StuntingRiskCalculator::evaluasiRisiko($anak);
        StuntingRiskCalculator::kirimPeringatanJikaBerisiko($anak, $assessment);

        // PBI-041: Kirim notifikasi risiko stunting jika terdeteksi risiko pertumbuhan
        $riwayat->setRelation('anak', $anak);
        NotifikasiService::evaluasiDanKirimNotifikasiRisikoStunting($riwayat, $giziData);

        $umurLabel = $umurData['label'];
        $redirectTarget = str_contains((string) url()->previous(), '/pengukuran-anak/riwayat/')
            ? redirect()->route('admin.pengukuran.riwayat', $anak->id)
            : redirect()->route('admin.pengukuran.index');

        return $redirectTarget
            ->with('success', "Catatan pengukuran untuk {$anak->nama} berhasil diperbarui!")
            ->with('success_message', "Catatan pengukuran {$anak->nama} (Usia: {$umurLabel}) tanggal "
                . Carbon::parse($validated['tanggal_pemeriksaan'])->translatedFormat('d F Y')
                . " berhasil diperbarui. Status Gizi: {$statusPertumbuhan}.")
            ->with('action', 'update');
    }

    /**
     * Memproses penyimpanan hasil pengukuran anak dari formulir Nakes (PBI-016).
     * Menerapkan Acceptance Criteria:
     * 1. Admin memilih pengguna dan anak, lalu mengisi hasil pengukuran dan tanggal pengukuran.
     * 2. Nilai kosong atau tidak wajar ditolak.
     */
    public function store(Request $request)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.pengukuran.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk rekam data tumbuh kembang anak. Pencatatan data antropometri merupakan wewenang Tenaga Kesehatan.',
            ]);
        }

        // Validasi input: Nilai kosong atau tidak wajar DITOLAK
        $validated = $request->validate([
            'anak_id' => ['required', 'exists:anaks,id'],
            'tanggal_pemeriksaan' => ['required', 'date', 'before_or_equal:today'],
            'berat_badan' => ['required', 'numeric', 'min:1.5', 'max:40.0'],
            'tinggi_badan' => ['required', 'numeric', 'min:30.0', 'max:150.0'],
            'lingkar_kepala' => ['nullable', 'numeric', 'min:20.0', 'max:65.0'],
            'lingkar_lengan_atas' => ['nullable', 'numeric', 'min:7.0', 'max:30.0'],
            'kpsp_status' => ['nullable', 'string', 'max:255'],
            'imunisasi' => ['nullable', 'string', 'max:255'],
            'vitamin_a' => ['nullable', 'string', 'max:255'],
            'obat_cacing' => ['nullable', 'string', 'max:255'],
            'catatan_klinis' => ['nullable', 'string', 'max:1000'],
            'tgl_kontrol_berikutnya' => ['nullable', 'date', 'after_or_equal:tanggal_pemeriksaan'],
            'waktu_kontrol_berikutnya' => ['nullable', 'date_format:H:i'],
            'jenis_layanan_berikutnya' => ['nullable', 'string', 'max:100'],
            'rencana_imunisasi' => ['nullable', 'string', 'max:255'],
            'nama_nakes' => ['nullable', 'string', 'max:255'],
            'faskes_pemeriksa' => ['nullable', 'string', 'max:255'],
        ], [
            'anak_id.required' => 'Pilihan anak wajib dipilih.',
            'anak_id.exists' => 'Data anak yang dipilih tidak ditemukan dalam sistem.',
            'tanggal_pemeriksaan.required' => 'Tanggal pengukuran wajib diisi.',
            'tanggal_pemeriksaan.before_or_equal' => 'Tanggal pengukuran tidak boleh melebihi hari ini.',
            'berat_badan.required' => 'Berat badan (BB) wajib diisi.',
            'berat_badan.numeric' => 'Berat badan harus berupa angka.',
            'berat_badan.min' => 'Nilai tidak wajar: Berat badan balita tidak boleh kurang dari 1.5 kg.',
            'berat_badan.max' => 'Nilai tidak wajar: Berat badan balita tidak boleh melebihi 40.0 kg.',
            'tinggi_badan.required' => 'Tinggi/panjang badan (TB) wajib diisi.',
            'tinggi_badan.numeric' => 'Tinggi badan harus berupa angka.',
            'tinggi_badan.min' => 'Nilai tidak wajar: Tinggi badan balita tidak boleh kurang dari 30.0 cm.',
            'tinggi_badan.max' => 'Nilai tidak wajar: Tinggi badan balita tidak boleh melebihi 150.0 cm.',
            'lingkar_kepala.numeric' => 'Lingkar kepala harus berupa angka.',
            'lingkar_kepala.min' => 'Nilai tidak wajar: Lingkar kepala tidak boleh kurang dari 20.0 cm.',
            'lingkar_kepala.max' => 'Nilai tidak wajar: Lingkar kepala tidak boleh melebihi 65.0 cm.',
            'lingkar_lengan_atas.numeric' => 'Lingkar lengan atas harus berupa angka.',
            'lingkar_lengan_atas.min' => 'Nilai tidak wajar: Lingkar lengan atas tidak boleh kurang dari 7.0 cm.',
            'lingkar_lengan_atas.max' => 'Nilai tidak wajar: Lingkar lengan atas tidak boleh melebihi 30.0 cm.',
        ]);

        $anak = Anak::findOrFail($validated['anak_id']);

        // ============================================================
        // PBI-017: Hitung Umur Otomatis dari Tanggal Lahir & Tanggal Ukur
        // Acceptance Criteria #1: Sistem menghitung umur saat pengukuran
        // ============================================================
        $umurData  = StatusGiziCalculator::hitungUmur(
            $anak->tanggal_lahir->format('Y-m-d'),
            $validated['tanggal_pemeriksaan']
        );
        $usiaBulan = $umurData['bulan'];

        // ============================================================
        // PBI-017: Hitung Status Gizi Otomatis sesuai Permenkes No. 2/2020
        // Acceptance Criteria #2: Status gizi ditentukan otomatis
        // ============================================================
        $bb = (float) $validated['berat_badan'];
        $tb = (float) $validated['tinggi_badan'];

        $giziData = StatusGiziCalculator::hitungStatusGizi(
            $usiaBulan,
            $bb,
            $tb,
            $anak->jenis_kelamin
        );

        $zScoreBBU          = $giziData['z_score_bb_u'] . ' (' . $giziData['status_bb_u'] . ')';
        $zScoreTBU          = $giziData['z_score_tb_u'] . ' (' . $giziData['status_tb_u'] . ')';
        $zScoreBBTB         = $giziData['z_score_bb_u']; // BB/TB menggunakan BB/U sebagai pendekatan
        $statusPertumbuhan  = $giziData['status_pertumbuhan'];
        $statusType         = $giziData['status_type'];

        // Default nama nakes & unit posyandu/faskes dari akun petugas yang sedang login
        $namaNakes = !empty($validated['nama_nakes']) ? $validated['nama_nakes'] : (Auth::check() ? Auth::user()->name : 'Tenaga Kesehatan');
        $faskes = (Auth::check() && Auth::user()->faskes_name)
            ? trim((string) Auth::user()->faskes_name)
            : (!empty($validated['faskes_pemeriksa']) ? $validated['faskes_pemeriksa'] : 'Posyandu');

        // Simpan ke database MySQL
        $riwayat = RiwayatTumbuhKembang::create([
            'anak_id'            => $anak->id,
            'nakes_id'           => Auth::id(),
            'tanggal_pemeriksaan'=> $validated['tanggal_pemeriksaan'],
            'usia_bulan'         => $usiaBulan,
            'berat_badan'        => $bb,
            'tinggi_badan'       => $tb,
            'lingkar_kepala'     => $validated['lingkar_kepala'] ?? null,
            'lingkar_lengan_atas'=> $validated['lingkar_lengan_atas'] ?? null,
            'z_score_bb_u'       => $zScoreBBU,
            'z_score_tb_u'       => $zScoreTBU,
            'z_score_bb_tb'      => $zScoreBBTB,
            'status_pertumbuhan' => $statusPertumbuhan,
            'status_type'        => $statusType,
            'catatan_klinis'     => $validated['catatan_klinis'] ?? $giziData['rekomendasi'],
            'tgl_kontrol_berikutnya' => $validated['tgl_kontrol_berikutnya'] ?? null,
            'waktu_kontrol_berikutnya' => $validated['waktu_kontrol_berikutnya'] ?? (!empty($validated['tgl_kontrol_berikutnya']) ? '08:00' : null),
            'jenis_layanan_berikutnya' => $validated['jenis_layanan_berikutnya'] ?? (!empty($validated['tgl_kontrol_berikutnya']) ? 'Penimbangan & Imunisasi' : null),
            'rencana_imunisasi'  => $validated['rencana_imunisasi'] ?? null,
            'nama_nakes'         => $namaNakes,
            'faskes_pemeriksa'   => $faskes,
            'kpsp_status'        => $validated['kpsp_status'] ?? 'Sesuai Umur',
            'imunisasi'          => $validated['imunisasi'] ?? 'Sesuai Jadwal Usia',
            'vitamin_a'          => $validated['vitamin_a'] ?? '-',
            'obat_cacing'        => $validated['obat_cacing'] ?? '-',
        ]);

        // Sinkronkan & kirim pengingat kontrol penimbangan/imunisasi anak bila langsung jatuh tempo
        $pengingatAnakService = app(PengingatAnakService::class);
        $pengingatAnakService->sinkronisasiUntukPengukuran($riwayat);
        if ($anak->user_id) {
            $pengingatAnakService->kirimPengingatJatuhTempo(null, $anak->user_id);
        }

        // Perbarui status gizi anak
        if (Schema::hasColumn('anaks', 'status_gizi')) {
            $anak->update([
                'status_gizi' => $statusPertumbuhan,
            ]);
        }

        // PBI-048: Picu notifikasi peringatan risiko stunting bila sedang/tinggi
        $assessment = StuntingRiskCalculator::evaluasiRisiko($anak);
        StuntingRiskCalculator::kirimPeringatanJikaBerisiko($anak, $assessment);

        // PBI-041: Kirim notifikasi ke orang tua jika terdeteksi risiko stunting / gangguan pertumbuhan
        $riwayat->setRelation('anak', $anak);
        NotifikasiService::evaluasiDanKirimNotifikasiRisikoStunting($riwayat, $giziData);

        $umurLabel = $umurData['label'];
        $redirectAfterStore = str_contains((string) url()->previous(), '/pengukuran-anak/riwayat/')
            ? redirect()->route('admin.pengukuran.riwayat', $anak->id)
            : redirect()->route('admin.pengukuran.index');

        return $redirectAfterStore
            ->with('success', "Hasil pengukuran untuk {$anak->nama} berhasil disimpan!")
            ->with('success_message', "Hasil pengukuran {$anak->nama} (Usia: {$umurLabel}) tanggal "
                . Carbon::parse($validated['tanggal_pemeriksaan'])->translatedFormat('d F Y')
                . " berhasil disimpan. Status Gizi: {$statusPertumbuhan}.")
            ->with('action', 'store');
    }

    /**
     * PBI-018: Menghapus riwayat hasil pengukuran & memperbarui status gizi anak.
     * Acceptance Criteria #2: Setelah dihapus, status gizi ikut terbaru.
     */
    public function destroy($id)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.pengukuran.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk rekam data tumbuh kembang anak. Penghapusan data merupakan wewenang Tenaga Kesehatan.',
            ]);
        }

        $riwayat = RiwayatTumbuhKembang::with(['anak', 'nakes'])->findOrFail($id);
        if (!$riwayat->canBeModifiedBy(Auth::user())) {
            $ownerFaskes = $riwayat->faskes_label !== '-' ? $riwayat->faskes_label : 'Posyandu pencatat';
            return redirect()->route('admin.pengukuran.index')->withErrors([
                'error' => "Akses ditolak. Data pengukuran ini dicatat oleh {$ownerFaskes}. Hanya tenaga kesehatan dari {$ownerFaskes} yang dapat menghapusnya.",
            ]);
        }

        $anak     = $riwayat->anak;
        $anakId   = $riwayat->anak_id;
        $namaAnak = $anak ? $anak->nama : 'Anak';
        $tgl      = Carbon::parse($riwayat->tanggal_pemeriksaan)->translatedFormat('d F Y');

        $riwayat->delete();

        // PBI-018 AC #2: Perbarui status gizi dari catatan terbaru yang tersisa
        if ($anak && Schema::hasColumn('anaks', 'status_gizi')) {
            $latestRiwayat = RiwayatTumbuhKembang::where('anak_id', $anak->id)
                ->orderBy('tanggal_pemeriksaan', 'desc')
                ->first();
            if ($latestRiwayat) {
                $anak->update(['status_gizi' => $latestRiwayat->status_pertumbuhan]);
            }
        }

        $redirectAfterDestroy = ($anakId && str_contains((string) url()->previous(), '/pengukuran-anak/riwayat/'))
            ? redirect()->route('admin.pengukuran.riwayat', $anakId)
            : redirect()->route('admin.pengukuran.index');

        return $redirectAfterDestroy
            ->with('success', "Catatan pengukuran untuk {$namaAnak} berhasil dihapus.")
            ->with('deleted', "Catatan pengukuran untuk {$namaAnak} berhasil dihapus.")
            ->with('action', 'delete');
    }

    /**
     * Unduh Rekapitulasi Data Pengukuran & Tumbuh Kembang Balita dalam format XLS / Spreadsheet.
     * URL: GET /admin/pengukuran-anak/export-xls
     */
    public function exportXls(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login');
        }

        $this->ensureDemoAnakData();

        $query = RiwayatTumbuhKembang::with(['anak.user'])
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->orderBy('id', 'desc');

        if ($search = $request->input('search')) {
            $query->where(function($q) use ($search) {
                $q->whereHas('anak', function($qa) use ($search) {
                    $qa->where('nama', 'like', "%{$search}%")
                       ->orWhere('nik', 'like', "%{$search}%")
                       ->orWhereHas('user', function($qu) use ($search) {
                           $qu->where('name', 'like', "%{$search}%");
                       });
                })->orWhere('status_pertumbuhan', 'like', "%{$search}%")
                  ->orWhere('catatan_klinis', 'like', "%{$search}%");
            });
        }

        $tab = $request->input('tab', 'semua');
        if ($tab === 'normal') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Normal%')
                  ->orWhere('status_pertumbuhan', 'like', '%Baik%')
                  ->orWhere('status_type', 'normal');
            });
        } elseif ($tab === 'stunting') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Stunting%')
                  ->orWhere('status_pertumbuhan', 'like', '%Stunted%')
                  ->orWhere('status_pertumbuhan', 'like', '%Pendek%')
                  ->orWhere('status_type', 'danger');
            });
        } elseif ($tab === 'faltering') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Faltering%')
                  ->orWhere('status_pertumbuhan', 'like', '%Tidak Naik%')
                  ->orWhere('status_pertumbuhan', 'like', '%Tetap%');
            });
        } elseif ($tab === 'kurang') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Kurang%')
                  ->orWhere('status_pertumbuhan', 'like', '%Wasting%');
            });
        } elseif ($tab === 'lebih') {
            $query->where(function($q) {
                $q->where('status_pertumbuhan', 'like', '%Lebih%')
                  ->orWhere('status_pertumbuhan', 'like', '%Gemuk%')
                  ->orWhere('status_pertumbuhan', 'like', '%Obesitas%');
            });
        }

        $filterAnakId = $request->query('filter_anak');
        if ($filterAnakId) {
            $query->where('anak_id', $filterAnakId);
        }

        $records = $query->get();
        $filename = 'Rekap_Tumbuh_Kembang_Balita_' . date('Ymd_His') . '.xls';

        $output = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $output .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
        $output .= '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Rekap Pengukuran Balita</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        $output .= '<style>
            th { background-color: #0284c7; color: #ffffff; font-weight: bold; padding: 8px 12px; border: 1px solid #94a3b8; text-align: center; }
            td { padding: 6px 10px; border: 1px solid #cbd5e1; vertical-align: middle; }
            .text-center { text-align: center; }
        </style></head><body>';

        $output .= '<h2 style="margin-bottom: 2px;">REKAPITULASI DATA TUMBUH KEMBANG BALITA (ANTROPOMETRI)</h2>';
        $output .= '<p style="margin-top: 0; font-size: 11pt; color: #475569;">NutriGrow - Portal Tenaga Kesehatan | Faskes: ' . htmlspecialchars(Auth::user()->faskes_name ?? 'Puskesmas & Posyandu') . ' | Tanggal Unduh: ' . date('d F Y, H:i') . ' WIB</p>';
        $output .= '<table border="1" cellpadding="5" cellspacing="0">';
        $output .= '<thead><tr>
            <th>No</th>
            <th>Tanggal Ukur</th>
            <th>Nama Anak</th>
            <th>NIK Anak</th>
            <th>Jenis Kelamin</th>
            <th>Tanggal Lahir</th>
            <th>Nama Ibu / Orang Tua</th>
            <th>Usia Saat Ukur</th>
            <th>Berat Badan (kg)</th>
            <th>Tinggi Badan (cm)</th>
            <th>Lingkar Kepala (cm)</th>
            <th>Lingkar Lengan (cm)</th>
            <th>Status Gizi / Pertumbuhan</th>
            <th>Catatan Klinis</th>
            <th>Pemeriksa</th>
            <th>Fasilitas Kesehatan</th>
        </tr></thead><tbody>';

        $no = 1;
        foreach ($records as $item) {
            $anak = $item->anak;
            $namaAnak = $anak ? $anak->nama : 'Balita';
            $nikAnak = $anak && $anak->nik ? "'" . $anak->nik : '-';
            $jk = $anak ? ($anak->jenis_kelamin === 'L' ? 'Laki-laki' : 'Perempuan') : '-';
            $tglLahir = $anak && $anak->tanggal_lahir ? Carbon::parse($anak->tanggal_lahir)->format('d/m/Y') : '-';
            $namaIbu = $anak && $anak->user ? $anak->user->name : '-';
            $tglUkur = $item->tanggal_pemeriksaan ? Carbon::parse($item->tanggal_pemeriksaan)->format('d/m/Y') : '-';
            $usiaUkur = $item->usia_bulan ? $item->usia_bulan . ' Bulan' : '-';
            $bb = $item->berat_badan ? number_format($item->berat_badan, 1, ',', '.') : '-';
            $tb = $item->tinggi_badan ? number_format($item->tinggi_badan, 1, ',', '.') : '-';
            $lk = $item->lingkar_kepala ? number_format($item->lingkar_kepala, 1, ',', '.') : '-';
            $lla = $item->lingkar_lengan_atas ? number_format($item->lingkar_lengan_atas, 1, ',', '.') : '-';
            $status = $item->status_pertumbuhan ?: 'Normal';
            $catatan = $item->catatan_klinis ?: '-';
            $nakes = $item->nama_nakes ?: (Auth::user()->name ?? 'Petugas Posyandu');
            $faskes = $item->faskes_pemeriksa ?: (Auth::user()->faskes_name ?? 'Posyandu Mawar');

            $output .= '<tr>';
            $output .= '<td class="text-center">' . $no++ . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($tglUkur) . '</td>';
            $output .= '<td><strong>' . htmlspecialchars($namaAnak) . '</strong></td>';
            $output .= '<td>' . htmlspecialchars($nikAnak) . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($jk) . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($tglLahir) . '</td>';
            $output .= '<td>' . htmlspecialchars($namaIbu) . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($usiaUkur) . '</td>';
            $output .= '<td class="text-center">' . $bb . '</td>';
            $output .= '<td class="text-center">' . $tb . '</td>';
            $output .= '<td class="text-center">' . $lk . '</td>';
            $output .= '<td class="text-center">' . $lla . '</td>';
            $output .= '<td>' . htmlspecialchars($status) . '</td>';
            $output .= '<td>' . htmlspecialchars($catatan) . '</td>';
            $output .= '<td>' . htmlspecialchars($nakes) . '</td>';
            $output .= '<td>' . htmlspecialchars($faskes) . '</td>';
            $output .= '</tr>';
        }

        $output .= '</tbody></table></body></html>';

        return response($output, 200, [
            'Content-Type' => 'application/vnd.ms-excel; charset=utf-8',
            'Content-Disposition' => 'attachment; filename="' . $filename . '"',
            'Cache-Control' => 'max-age=0, no-cache, no-store, must-revalidate',
            'Pragma' => 'no-cache',
            'Expires' => '0',
        ]);
    }
}
