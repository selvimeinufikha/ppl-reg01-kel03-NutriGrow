<?php

namespace App\Http\Controllers;

use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\User;
use App\Services\NotifikasiService;
use App\Services\PengingatPemeriksaanService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AdminPemeriksaanKehamilanController extends Controller
{
    /**
     * Halaman Utama Data Pemeriksaan Kehamilan (Portal Admin & Nakes).
     * URL: /admin/pemeriksaan-kehamilan
     */
    public function index(Request $request): View|RedirectResponse
    {
        // 1. Proteksi Autentikasi
        if (!Auth::check()) {
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Silakan masuk ke Portal Admin & Nakes terlebih dahulu.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        // 2. Proteksi Peran (Hanya Admin / Nakes / Faskes)
        if (method_exists($user, 'isStaffOrAdmin') && !$user->isStaffOrAdmin()) {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Akses ditolak. Halaman ini khusus untuk Tenaga Kesehatan & Administrator Faskes.',
            ]);
        }

        // Data Akun Petugas
        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $adminName = $user->name ?: 'dr. Siti Nurhaliza, Sp.A';
        $adminEmail = $user->email;
        $adminRole = $isSuperAdmin ? 'Super Administrator' : ($user->role === 'nakes' ? 'Tenaga Kesehatan (Bidan/Dokter)' : 'Administrator Faskes');
        $faskesName = $user->faskes_name ?: 'Puskesmas Gambir';
        $nipStr = $user->nip_str ?: 'STR-19880412-2023-019';

        Carbon::setLocale('id');
        $now = Carbon::now();
        $tanggalHariIni = $now->translatedFormat('l, j F Y');

        $bulanOptions = [
            ['val' => 'all', 'label' => 'Semua Bulan'],
            ['val' => $now->format('Y-m'), 'label' => 'Bulan Ini: ' . $now->translatedFormat('F Y')],
            ['val' => $now->copy()->subMonth()->format('Y-m'), 'label' => $now->copy()->subMonth()->translatedFormat('F Y')],
            ['val' => $now->copy()->subMonths(2)->format('Y-m'), 'label' => $now->copy()->subMonths(2)->translatedFormat('F Y')],
        ];
        $bulanFilter = $request->input('bulan', 'all');

        // 3. Query Data Pemeriksaan dengan Filter & Pencarian
        $query = PemeriksaanKehamilan::with(['ibu', 'kehamilan', 'nakes'])
            ->orderBy('tgl_periksa', 'desc')
            ->orderBy('id', 'desc');

        if ($bulanFilter && $bulanFilter !== 'all' && preg_match('/^\d{4}-\d{2}$/', $bulanFilter)) {
            [$yr, $mo] = explode('-', $bulanFilter);
            $query->whereYear('tgl_periksa', (int) $yr)->whereMonth('tgl_periksa', (int) $mo);
        }

        // Pencarian (Nama Ibu, NIK, No KIA, atau Catatan)
        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('ibu', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                      ->orWhere('nik', 'like', "%{$search}%")
                      ->orWhere('no_kia', 'like', "%{$search}%");
                })->orWhereHas('kehamilan', function ($k) use ($search) {
                    $k->where('gravida', 'like', "%{$search}%");
                })->orWhere('catatan_klinis', 'like', "%{$search}%");
            });
        }

        // Filter Tab Kategori (Pill Buttons)
        $tab = $request->input('tab', 'semua');
        if ($tab === 'kek') {
            $query->whereIn('status_kek', ['risiko_kek', 'kek_berat']);
        } elseif ($tab === 'anemia') {
            $query->where('status_anemia', '!=', 'normal');
        } elseif ($tab === 'normal') {
            $query->where('status_kek', 'normal')->where('status_anemia', 'normal');
        } elseif ($tab === 'trimester_1') {
            $query->where('trimester', 1);
        } elseif ($tab === 'trimester_2') {
            $query->where('trimester', 2);
        } elseif ($tab === 'trimester_3') {
            $query->where('trimester', 3);
        }

        // Filter Risiko Dropdown
        if ($filterRisiko = $request->input('filter_risiko')) {
            if ($filterRisiko === 'kek') {
                $query->whereIn('status_kek', ['risiko_kek', 'kek_berat']);
            } elseif ($filterRisiko === 'anemia') {
                $query->where('status_anemia', '!=', 'normal');
            } elseif ($filterRisiko === 'normal') {
                $query->where('status_kek', 'normal')->where('status_anemia', 'normal');
            } elseif ($filterRisiko === 'hipertensi') {
                $query->whereIn('status_tekanan_darah', ['pra_hipertensi', 'hipertensi']);
            }
        }

        // Filter Penelusuran Berdasarkan Pengguna/Kehamilan Tertentu (PBI-015)
        $selectedKehamilanId = $request->input('kehamilan_id');
        $selectedUserId = $request->input('user_id');
        $selectedPasienInfo = null;

        if ($selectedKehamilanId) {
            $query->where('kehamilan_id', $selectedKehamilanId);
            $kehamilanObj = Kehamilan::with('ibu')->find($selectedKehamilanId);
            if ($kehamilanObj) {
                $selectedPasienInfo = [
                    'kehamilan_id' => $kehamilanObj->id,
                    'user_id' => $kehamilanObj->user_id,
                    'nama' => $kehamilanObj->ibu ? $kehamilanObj->ibu->name : 'Ibu Hamil',
                    'nik' => $kehamilanObj->ibu ? $kehamilanObj->ibu->nik : '-',
                    'gravida' => $kehamilanObj->gravida ?: 'G1P0A0',
                ];
            }
        } elseif ($selectedUserId) {
            $query->where('user_id', $selectedUserId);
            $userObj = User::find($selectedUserId);
            if ($userObj) {
                $selectedPasienInfo = [
                    'kehamilan_id' => null,
                    'user_id' => $userObj->id,
                    'nama' => $userObj->name,
                    'nik' => $userObj->nik ?: '-',
                    'gravida' => '-',
                ];
            }
        }

        // Data Pemeriksaan dengan Paginasi (Tetap tersedia & dikelompokkan per Ibu Hamil)
        $matchingRecords = (clone $query)->get();
        $pemeriksaans = $query->paginate(6)->withQueryString();
        $pemeriksaans->getCollection()->transform(function ($item) use ($user) {
            $item->setAttribute('can_modify', $item->canBeModifiedBy($user));
            $item->setAttribute('faskes_label', $item->faskes_label);
            return $item;
        });

        $groupedKehamilanIds = $matchingRecords->pluck('kehamilan_id')->unique()->values();
        $allHistoryByKehamilan = PemeriksaanKehamilan::with(['ibu', 'kehamilan', 'nakes'])
            ->whereIn('kehamilan_id', $groupedKehamilanIds)
            ->orderBy('tgl_periksa', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($item) use ($user) {
                $item->setAttribute('can_modify', $item->canBeModifiedBy($user));
                $item->setAttribute('faskes_label', $item->faskes_label);
                $item->setAttribute('tgl_periksa_formatted', $item->tgl_periksa ? Carbon::parse($item->tgl_periksa)->translatedFormat('d M Y') : '-');
                $item->setAttribute('edit_url', route('admin.pemeriksaan.update', $item->id));
                $item->setAttribute('delete_url', route('admin.pemeriksaan.destroy', $item->id));
                return $item;
            })
            ->groupBy('kehamilan_id');

        $allPasienGroups = $matchingRecords->groupBy('kehamilan_id')->map(function ($filteredVisits, $kehamilanId) use ($allHistoryByKehamilan) {
            $allVisits = $allHistoryByKehamilan->get($kehamilanId, $filteredVisits);
            $latest = $allVisits->first() ?: $filteredVisits->first();
            $ibu = $latest->ibu;
            $kehamilan = $latest->kehamilan;
            $faskesNames = $allVisits->pluck('faskes_label')->filter(fn ($v) => $v && $v !== '-')->unique()->values();

            return [
                'kehamilan_id' => $kehamilanId,
                'ibu' => $ibu,
                'kehamilan' => $kehamilan,
                'latest' => $latest,
                'total_kunjungan' => $allVisits->count(),
                'posyandu_list' => $faskesNames,
                'visits' => $allVisits->values(),
            ];
        })->values();

        $currentPage = \Illuminate\Pagination\Paginator::resolveCurrentPage();
        $perPage = 6;
        $pasienGroups = new \Illuminate\Pagination\LengthAwarePaginator(
            $allPasienGroups->forPage($currentPage, $perPage)->values(),
            $allPasienGroups->count(),
            $perPage,
            $currentPage,
            ['path' => $request->url(), 'query' => $request->query()]
        );

        // 4. Hitung Statistik Riil dari Basis Data
        $totalPemeriksaanCount = PemeriksaanKehamilan::count();
        $bulanIniCount = PemeriksaanKehamilan::whereMonth('tgl_periksa', $now->month)
            ->whereYear('tgl_periksa', $now->year)
            ->count();

        $prevMonth = $now->copy()->subMonth();
        $prevMonthCount = PemeriksaanKehamilan::whereMonth('tgl_periksa', $prevMonth->month)
            ->whereYear('tgl_periksa', $prevMonth->year)
            ->count();

        if ($prevMonthCount > 0) {
            $diffPct = round((($bulanIniCount - $prevMonthCount) / $prevMonthCount) * 100, 1);
            $growthStr = ($diffPct >= 0 ? '+' : '') . $diffPct . '%';
        } else {
            $growthStr = $bulanIniCount > 0 ? "+{$bulanIniCount} pemeriksaan" : '0 pemeriksaan';
        }

        $kekCount = PemeriksaanKehamilan::whereIn('status_kek', ['risiko_kek', 'kek_berat'])->count();
        $anemiaCount = PemeriksaanKehamilan::where('status_anemia', '!=', 'normal')->count();

        // Jadwal kontrol aktif (>= hari ini)
        $kontrolCount = PemeriksaanKehamilan::whereNotNull('tgl_kontrol_berikutnya')
            ->whereDate('tgl_kontrol_berikutnya', '>=', Carbon::today())
            ->count();

        $kontrolSegeraCount = PemeriksaanKehamilan::whereNotNull('tgl_kontrol_berikutnya')
            ->whereDate('tgl_kontrol_berikutnya', '>=', Carbon::today())
            ->whereDate('tgl_kontrol_berikutnya', '<=', Carbon::today()->addDays(3))
            ->count();

        $statistics = [
            'total_pemeriksaan' => [
                'val' => (string) $bulanIniCount,
                'growth' => $growthStr,
                'growth_note' => 'dari bulan ' . $prevMonth->translatedFormat('F Y') . " (Total: {$totalPemeriksaanCount})",
            ],
            'terjadwal_kontrol' => [
                'val' => (string) $kontrolCount,
                'sub' => "{$kontrolSegeraCount} Kunjungan",
                'note' => 'dijadwalkan dalam 3 hari ke depan',
            ],
            'perlu_intervensi_kek' => [
                'val' => (string) $kekCount,
                'badge' => 'LiLA < 23.5 cm',
                'note' => 'Rekomendasi PMT Rutin',
            ],
            'perhatian_anemia' => [
                'val' => (string) $anemiaCount,
                'badge' => 'Hb < 11.0 g/dL',
                'note' => 'Evaluasi Tablet Fe 90 butir',
            ],
        ];

        // 5. Data Pasien Ibu Hamil Aktif untuk Formulir Pemilihan Pasien (Modal Tambah)
        // Satu ibu (user_id) ditampilkan satu kali; prioritaskan kehamilan yang sudah memiliki riwayat pemeriksaan lalu kehamilan terbaru.
        $daftarIbuHamil = Kehamilan::with('ibu')
            ->withCount('pemeriksaans')
            ->whereHas('ibu')
            ->where(function ($q) {
                $q->whereIn('status', ['aktif', 'berlangsung'])
                  ->orWhereNull('status');
            })
            ->orderByRaw('CASE WHEN pemeriksaans_count > 0 THEN 0 ELSE 1 END ASC')
            ->orderBy('id', 'desc')
            ->get()
            ->unique('user_id')
            ->values()
            ->map(function ($k) {
                $ibu = $k->ibu;
                $pemeriksaanTerakhir = $k->pemeriksaans()->first();
                $gravida = $k->gravida ?: 'G1P0A0';
                $hplFormatted = $k->hpl ? Carbon::parse($k->hpl)->translatedFormat('d M Y') : 'HPL Belum Ada';
                return [
                    'kehamilan_id' => $k->id,
                    'user_id' => $k->user_id,
                    'nama' => $ibu ? $ibu->name : 'Ibu Hamil',
                    'nik' => $ibu ? ($ibu->nik ?: '-') : '-',
                    'no_kia' => $ibu ? ($ibu->no_kia ?: '-') : '-',
                    'usia' => $ibu ? $ibu->usia_tahun : null,
                    'gravida' => $gravida,
                    'hpl' => $k->hpl ? Carbon::parse($k->hpl)->format('Y-m-d') : null,
                    'hpl_formatted' => $hplFormatted,
                    'gravida_hpl_label' => $gravida . ' • HPL ' . ($k->hpl ? Carbon::parse($k->hpl)->translatedFormat('d M Y') : '-'),
                    'estimasi_gestasi' => $k->estimasi_gestasi_minggu,
                    'bb_terakhir' => $pemeriksaanTerakhir ? (float) $pemeriksaanTerakhir->berat_badan : ($k->berat_badan_pra_hamil ? (float) $k->berat_badan_pra_hamil : 55.0),
                    'lila_terakhir' => $pemeriksaanTerakhir ? (float) $pemeriksaanTerakhir->lila : ($k->lila_pra_hamil ? (float) $k->lila_pra_hamil : 24.0),
                ];
            });

        return view('DashboardAdmin.pemeriksaan-kehamilan.index', compact(
            'adminName',
            'adminEmail',
            'adminRole',
            'faskesName',
            'nipStr',
            'tanggalHariIni',
            'statistics',
            'pemeriksaans',
            'pasienGroups',
            'daftarIbuHamil',
            'tab',
            'selectedKehamilanId',
            'selectedPasienInfo',
            'bulanOptions',
            'bulanFilter'
        ));
    }

    /**
     * Halaman Khusus Riwayat Pemeriksaan Kehamilan per Pasien (Halaman Terpisah).
     * URL: /admin/pemeriksaan-kehamilan/riwayat/{kehamilanId}
     */
    public function riwayat(int $kehamilanId): View|RedirectResponse
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Silakan masuk ke Portal Admin & Nakes terlebih dahulu.',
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

        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $adminName = $user->name ?: 'Tenaga Kesehatan';
        $adminEmail = $user->email;
        $adminRole = $isSuperAdmin ? 'Super Administrator' : ($user->role === 'nakes' ? 'Tenaga Kesehatan (Bidan/Dokter)' : 'Administrator Faskes');
        $faskesName = $user->faskes_name ?: 'Posyandu';
        $nipStr = $user->nip_str ?: '-';

        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $kehamilan = Kehamilan::with('ibu')->findOrFail($kehamilanId);
        $ibu = $kehamilan->ibu;

        $visits = PemeriksaanKehamilan::with(['ibu', 'kehamilan', 'nakes'])
            ->where('kehamilan_id', $kehamilanId)
            ->orderBy('tgl_periksa', 'desc')
            ->orderBy('id', 'desc')
            ->get()
            ->map(function ($item) use ($user) {
                $item->setAttribute('can_modify', $item->canBeModifiedBy($user));
                $item->setAttribute('faskes_label', $item->faskes_label);
                $item->setAttribute('tgl_periksa_formatted', $item->tgl_periksa ? Carbon::parse($item->tgl_periksa)->translatedFormat('d M Y') : '-');
                $item->setAttribute('edit_url', route('admin.pemeriksaan.update', $item->id));
                $item->setAttribute('delete_url', route('admin.pemeriksaan.destroy', $item->id));
                return $item;
            });

        $posyanduList = $visits->pluck('faskes_label')->filter(fn ($v) => $v && $v !== '-')->unique()->values();

        return view('DashboardAdmin.pemeriksaan-kehamilan.riwayat', compact(
            'adminName',
            'adminEmail',
            'adminRole',
            'faskesName',
            'nipStr',
            'tanggalHariIni',
            'isSuperAdmin',
            'kehamilan',
            'ibu',
            'visits',
            'posyanduList'
        ));
    }

    /**
     * Endpoint API JSON untuk mengambil info pasien kehamilan tertentu.
     * URL: /admin/pemeriksaan-kehamilan/pasien/{kehamilanId}
     */
    public function getPasienInfo(int $kehamilanId): JsonResponse
    {
        $kehamilan = Kehamilan::with('ibu', 'pemeriksaans')->find($kehamilanId);

        if (!$kehamilan) {
            return response()->json(['success' => false, 'message' => 'Data kehamilan tidak ditemukan.'], 404);
        }

        $ibu = $kehamilan->ibu;
        $terakhir = $kehamilan->pemeriksaans()->first();

        return response()->json([
            'success' => true,
            'data' => [
                'kehamilan_id' => $kehamilan->id,
                'user_id' => $kehamilan->user_id,
                'nama' => $ibu ? $ibu->name : 'Ibu Hamil',
                'nik' => $ibu ? $ibu->nik : '-',
                'no_kia' => $ibu ? $ibu->no_kia : '-',
                'usia' => $ibu ? $ibu->usia_tahun : null,
                'gravida' => $kehamilan->gravida ?: 'G1P0A0',
                'hpl' => $kehamilan->hpl ? Carbon::parse($kehamilan->hpl)->format('Y-m-d') : null,
                'hpl_formatted' => $kehamilan->hpl ? Carbon::parse($kehamilan->hpl)->translatedFormat('d M Y') : '-',
                'gravida_hpl_label' => ($kehamilan->gravida ?: 'G1P0A0') . ' • HPL ' . ($kehamilan->hpl ? Carbon::parse($kehamilan->hpl)->translatedFormat('d M Y') : '-'),
                'estimasi_gestasi' => $kehamilan->estimasi_gestasi_minggu,
                'bb_terakhir' => $terakhir ? (float) $terakhir->berat_badan : ($kehamilan->berat_badan_pra_hamil ? (float) $kehamilan->berat_badan_pra_hamil : null),
                'lila_terakhir' => $terakhir ? (float) $terakhir->lila : ($kehamilan->lila_pra_hamil ? (float) $kehamilan->lila_pra_hamil : null),
            ],
        ]);
    }

    /**
     * Pastikan hanya tenaga kesehatan berwenang (bukan pengguna biasa / superadmin) yang dapat mengubah data pemeriksaan.
     */
    private function authorizeNakesMutation(Request $request, string $aksiLabel = 'Mengubah'): RedirectResponse|JsonResponse|null
    {
        $user = Auth::user();
        if (!$user) {
            if ($request->wantsJson() || $request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Autentikasi diperlukan.'], 401);
            }
            return redirect()->route('admin.login');
        }

        if (method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin()) {
            $msg = "Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk rekam medis pemeriksaan kehamilan. {$aksiLabel} data klinis merupakan wewenang Tenaga Kesehatan.";
            if ($request->wantsJson() || $request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk rekam medis kehamilan.'], 403);
            }
            return redirect()->route('admin.pemeriksaan.index')->withErrors(['error' => $msg]);
        }

        if ($user->role === 'user' || !in_array($user->role, ['nakes', 'bidan', 'dokter', 'petugas', 'admin', 'ahli_gizi'], true)) {
            $msg = 'Akses ditolak. Hanya tenaga kesehatan yang berwenang mengubah data pemeriksaan kehamilan.';
            if ($request->wantsJson() || $request->expectsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            abort(403, $msg);
        }

        return null;
    }

    /**
     * Simpan Formulir Pemeriksaan Kehamilan Baru (Backend Validation & Decision Support).
     * URL: POST /admin/pemeriksaan-kehamilan
     */
    public function store(Request $request): RedirectResponse|JsonResponse
    {
        if ($denied = $this->authorizeNakesMutation($request, 'Pencatatan')) {
            return $denied;
        }

        // 1. Validasi Input Hasil Pemeriksaan (Menolak nilai kosong atau tidak wajar)
        $validated = $request->validate([
            'kehamilan_id' => 'required|exists:kehamilans,id',
            'tgl_periksa' => 'required|date',
            'usia_gestasi_minggu' => 'required|integer|min:1|max:44',
            'berat_badan' => 'required|numeric|min:35|max:180',
            'tekanan_darah' => [
                'required',
                'regex:/^\d{2,3}\/\d{2,3}$/',
                function ($attribute, $value, $fail) {
                    $parts = explode('/', $value);
                    $sistol = (int) ($parts[0] ?? 0);
                    $diastol = (int) ($parts[1] ?? 0);
                    if ($sistol < 70 || $sistol > 240) {
                        $fail('Nilai tekanan darah sistol tidak wajar (harus di antara 70 - 240 mmHg).');
                    }
                    if ($diastol < 40 || $diastol > 150) {
                        $fail('Nilai tekanan darah diastol tidak wajar (harus di antara 40 - 150 mmHg).');
                    }
                    if ($sistol <= $diastol) {
                        $fail('Nilai tekanan sistol harus lebih tinggi daripada tekanan diastol.');
                    }
                },
            ],
            'lila' => 'required|numeric|min:15|max:50',
            'hb' => 'required|numeric|min:4|max:20',
            'tfu' => 'required|numeric|min:5|max:50',
            'djj' => 'required|integer|min:60|max:220',
            'catatan_klinis' => 'required|string|min:3|max:1500',
            'tgl_kontrol_berikutnya' => 'required|date|after_or_equal:tgl_periksa',
        ], [
            'kehamilan_id.required' => 'Pilih data ibu hamil yang diperiksa terlebih dahulu.',
            'kehamilan_id.exists' => 'Data ibu hamil tidak valid atau tidak terdaftar.',
            'tgl_periksa.required' => 'Tanggal pemeriksaan wajib diisi.',
            'tgl_periksa.date' => 'Format tanggal pemeriksaan tidak valid.',
            'usia_gestasi_minggu.required' => 'Usia gestasi dalam minggu wajib diisi.',
            'usia_gestasi_minggu.integer' => 'Usia gestasi harus berupa angka bulat.',
            'usia_gestasi_minggu.min' => 'Usia gestasi minimal 1 minggu.',
            'usia_gestasi_minggu.max' => 'Usia gestasi tidak wajar (maksimal 44 minggu).',
            'berat_badan.required' => 'Berat badan ibu wajib diisi.',
            'berat_badan.numeric' => 'Berat badan harus berupa angka numerik.',
            'berat_badan.min' => 'Nilai berat badan tidak wajar (minimal 35 kg).',
            'berat_badan.max' => 'Nilai berat badan tidak wajar (maksimal 180 kg).',
            'tekanan_darah.required' => 'Tekanan darah wajib diisi.',
            'tekanan_darah.regex' => 'Format tekanan darah harus sistol/diastol (contoh: 120/80).',
            'lila.required' => 'Pengukuran LiLA (Lingkar Lengan Atas) wajib diisi untuk penapisan KEK.',
            'lila.numeric' => 'Nilai LiLA harus berupa angka numerik.',
            'lila.min' => 'Nilai LiLA tidak wajar (minimal 15.0 cm).',
            'lila.max' => 'Nilai LiLA tidak wajar (maksimal 50.0 cm).',
            'hb.required' => 'Kadar hemoglobin (Hb) wajib diisi untuk penapisan anemia.',
            'hb.numeric' => 'Kadar hemoglobin (Hb) harus berupa angka numerik.',
            'hb.min' => 'Kadar hemoglobin (Hb) tidak wajar (minimal 4.0 g/dL).',
            'hb.max' => 'Kadar hemoglobin (Hb) tidak wajar (maksimal 20.0 g/dL).',
            'tfu.required' => 'Tinggi fundus uteri (TFU) wajib diisi.',
            'tfu.numeric' => 'Tinggi fundus uteri (TFU) harus berupa angka numerik.',
            'tfu.min' => 'Tinggi fundus (TFU) tidak wajar (minimal 5.0 cm).',
            'tfu.max' => 'Tinggi fundus (TFU) tidak wajar (maksimal 50.0 cm).',
            'djj.required' => 'Denyut jantung janin (DJJ) wajib diisi.',
            'djj.integer' => 'Denyut jantung janin (DJJ) harus berupa angka bulat.',
            'djj.min' => 'Denyut jantung janin (DJJ) tidak wajar (minimal 60 dpm).',
            'djj.max' => 'Denyut jantung janin (DJJ) tidak wajar (maksimal 220 dpm).',
            'catatan_klinis.required' => 'Catatan & rekomendasi klinis petugas wajib diisi.',
            'catatan_klinis.min' => 'Catatan klinis minimal 3 karakter.',
            'tgl_kontrol_berikutnya.required' => 'Tanggal jadwal kontrol berikutnya wajib diisi.',
            'tgl_kontrol_berikutnya.date' => 'Format tanggal kontrol berikutnya tidak valid.',
            'tgl_kontrol_berikutnya.after_or_equal' => 'Tanggal kontrol berikutnya tidak boleh lebih lampau dari tanggal pemeriksaan.',
        ]);

        $kehamilan = Kehamilan::findOrFail($validated['kehamilan_id']);

        // 2. Parsing Sistol dan Diastol
        $parts = explode('/', $validated['tekanan_darah']);
        $sistol = isset($parts[0]) ? (int) trim($parts[0]) : null;
        $diastol = isset($parts[1]) ? (int) trim($parts[1]) : null;

        $lila = (float) $validated['lila'];
        $hb = !empty($validated['hb']) ? (float) $validated['hb'] : null;
        $gestasi = (int) $validated['usia_gestasi_minggu'];

        // 3. Tentukan Trimester
        if ($gestasi <= 13) {
            $trimester = 1;
        } elseif ($gestasi <= 27) {
            $trimester = 2;
        } else {
            $trimester = 3;
        }

        // 4. Hitung Perubahan Berat Badan dibanding pemeriksaan terakhir
        $bbSekarang = (float) $validated['berat_badan'];
        $pemeriksaanSebelumnya = PemeriksaanKehamilan::where('kehamilan_id', $kehamilan->id)
            ->whereDate('tgl_periksa', '<=', $validated['tgl_periksa'])
            ->orderBy('tgl_periksa', 'desc')
            ->first();

        $perubahanBb = null;
        if ($pemeriksaanSebelumnya) {
            $perubahanBb = round($bbSekarang - (float) $pemeriksaanSebelumnya->berat_badan, 2);
        } elseif ($kehamilan->berat_badan_pra_hamil) {
            $perubahanBb = round($bbSekarang - (float) $kehamilan->berat_badan_pra_hamil, 2);
        }

        // 5. Evaluasi Klinis Standar Kemenkes RI & WHO
        $evaluasi = PemeriksaanKehamilan::evaluateKlinis($lila, $hb, $sistol, $diastol, $gestasi);

        // Petugas Nakes & Unit Posyandu/Faskes pemeriksa
        $nakesId = Auth::id();
        $faskesPemeriksa = Auth::user()?->faskes_name ? trim((string) Auth::user()->faskes_name) : null;

        // 6. Simpan Rekam Pemeriksaan Kehamilan Baru
        $pemeriksaan = PemeriksaanKehamilan::create([
            'kehamilan_id' => $kehamilan->id,
            'user_id' => $kehamilan->user_id,
            'nakes_id' => $nakesId,
            'faskes_pemeriksa' => $faskesPemeriksa,
            'tgl_periksa' => $validated['tgl_periksa'],
            'jam_periksa' => Carbon::now()->format('H:i'),
            'usia_gestasi_minggu' => $gestasi,
            'trimester' => $trimester,
            'berat_badan' => $bbSekarang,
            'perubahan_bb' => $perubahanBb,
            'tekanan_darah' => $validated['tekanan_darah'],
            'sistol' => $sistol,
            'diastol' => $diastol,
            'lila' => $lila,
            'hb' => $hb,
            'tfu' => !empty($validated['tfu']) ? (float) $validated['tfu'] : null,
            'djj' => !empty($validated['djj']) ? (int) $validated['djj'] : null,
            'status_kek' => $evaluasi['status_kek'],
            'status_anemia' => $evaluasi['status_anemia'],
            'status_tekanan_darah' => $evaluasi['status_tekanan_darah'],
            'kesimpulan_risiko' => $evaluasi['kesimpulan_risiko'],
            'catatan_klinis' => $validated['catatan_klinis'] ?? null,
            'tgl_kontrol_berikutnya' => $validated['tgl_kontrol_berikutnya'] ?? null,
        ]);

        // Sinkronkan & picu pengingat kontrol kehamilan bila sudah memasuki masa H-3
        $pengingatService = app(PengingatPemeriksaanService::class);
        $pengingatService->sinkronisasiUntukPemeriksaan($pemeriksaan);
        $pengingatService->kirimPengingatJatuhTempo(null, $pemeriksaan->user_id);

        // PBI-040: Kirim notifikasi otomatis (belum dibaca) saat hasil pemeriksaan disimpan
        NotifikasiService::kirimNotifikasiHasilPemeriksaan($pemeriksaan);

        $pesanSukses = "Rekam pemeriksaan kehamilan untuk {$kehamilan->ibu->name} berhasil disimpan!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $pesanSukses,
                'data' => $pemeriksaan,
            ]);
        }

        if (str_contains((string) url()->previous(), '/pemeriksaan-kehamilan/riwayat/')) {
            return redirect()->route('admin.pemeriksaan.riwayat', $kehamilan->id)
                ->with('success', $pesanSukses)
                ->with('action', 'create');
        }

        return redirect()->route('admin.pemeriksaan.index')
            ->with('success', $pesanSukses)
            ->with('action', 'create');
    }

    /**
     * Detail Rekam Pemeriksaan Kehamilan (JSON API).
     * URL: GET /admin/pemeriksaan-kehamilan/{id}
     */
    public function show(int $id): JsonResponse
    {
        $pemeriksaan = PemeriksaanKehamilan::with(['ibu', 'kehamilan', 'nakes'])->findOrFail($id);
        $pemeriksaan->setAttribute('can_modify', $pemeriksaan->canBeModifiedBy(Auth::user()));
        $pemeriksaan->setAttribute('faskes_label', $pemeriksaan->faskes_label);

        return response()->json([
            'success' => true,
            'data' => $pemeriksaan,
        ]);
    }

    /**
     * Ambil Data Pemeriksaan untuk Formulir Edit (JSON API).
     * URL: GET /admin/pemeriksaan-kehamilan/{id}/edit
     */
    public function edit(int $id): JsonResponse|RedirectResponse
    {
        if ($denied = $this->authorizeNakesMutation(request(), 'Pengubahan')) {
            return $denied;
        }

        $pemeriksaan = PemeriksaanKehamilan::with(['ibu', 'kehamilan', 'nakes'])->findOrFail($id);

        if (!$pemeriksaan->canBeModifiedBy(Auth::user())) {
            $ownerFaskes = $pemeriksaan->faskes_label !== '-' ? $pemeriksaan->faskes_label : 'Posyandu pencatat';
            return response()->json([
                'success' => false,
                'message' => "Akses ditolak. Data pemeriksaan ini dicatat oleh {$ownerFaskes}. Anda hanya dapat melihat detail.",
            ], 403);
        }

        return response()->json([
            'success' => true,
            'data' => $pemeriksaan,
        ]);
    }

    /**
     * Perbarui Rekam Pemeriksaan Kehamilan (PBI-015: Backend Update & Re-Evaluation).
     * URL: PUT /admin/pemeriksaan-kehamilan/{id}
     */
    public function update(Request $request, int $id): RedirectResponse|JsonResponse
    {
        if ($denied = $this->authorizeNakesMutation($request, 'Pengubahan')) {
            return $denied;
        }

        $pemeriksaan = PemeriksaanKehamilan::with(['ibu', 'kehamilan', 'nakes'])->findOrFail($id);
        if (!$pemeriksaan->canBeModifiedBy(Auth::user())) {
            $ownerFaskes = $pemeriksaan->faskes_label !== '-' ? $pemeriksaan->faskes_label : 'Posyandu pencatat';
            $msg = "Akses ditolak. Data pemeriksaan ini dicatat oleh {$ownerFaskes}. Hanya tenaga kesehatan dari {$ownerFaskes} yang dapat mengubahnya.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return redirect()->route('admin.pemeriksaan.index')->withErrors(['error' => $msg]);
        }

        $kehamilan = $pemeriksaan->kehamilan;

        // 1. Validasi Input (Menolak nilai kosong atau tidak wajar)
        $validated = $request->validate([
            'tgl_periksa' => 'required|date',
            'usia_gestasi_minggu' => 'required|integer|min:1|max:44',
            'berat_badan' => 'required|numeric|min:35|max:180',
            'tekanan_darah' => [
                'required',
                'regex:/^\d{2,3}\/\d{2,3}$/',
                function ($attribute, $value, $fail) {
                    $parts = explode('/', $value);
                    $sistol = (int) ($parts[0] ?? 0);
                    $diastol = (int) ($parts[1] ?? 0);
                    if ($sistol < 70 || $sistol > 240) {
                        $fail('Nilai tekanan darah sistol tidak wajar (harus di antara 70 - 240 mmHg).');
                    }
                    if ($diastol < 40 || $diastol > 150) {
                        $fail('Nilai tekanan darah diastol tidak wajar (harus di antara 40 - 150 mmHg).');
                    }
                    if ($sistol <= $diastol) {
                        $fail('Nilai tekanan sistol harus lebih tinggi daripada tekanan diastol.');
                    }
                },
            ],
            'lila' => 'required|numeric|min:15|max:50',
            'hb' => 'required|numeric|min:4|max:20',
            'tfu' => 'required|numeric|min:5|max:50',
            'djj' => 'required|integer|min:60|max:220',
            'catatan_klinis' => 'required|string|min:3|max:1500',
            'tgl_kontrol_berikutnya' => 'required|date|after_or_equal:tgl_periksa',
        ], [
            'tgl_periksa.required' => 'Tanggal pemeriksaan wajib diisi.',
            'tgl_periksa.date' => 'Format tanggal pemeriksaan tidak valid.',
            'usia_gestasi_minggu.required' => 'Usia gestasi dalam minggu wajib diisi.',
            'usia_gestasi_minggu.integer' => 'Usia gestasi harus berupa angka bulat.',
            'usia_gestasi_minggu.min' => 'Usia gestasi minimal 1 minggu.',
            'usia_gestasi_minggu.max' => 'Usia gestasi tidak wajar (maksimal 44 minggu).',
            'berat_badan.required' => 'Berat badan ibu wajib diisi.',
            'berat_badan.numeric' => 'Berat badan harus berupa angka numerik.',
            'berat_badan.min' => 'Nilai berat badan tidak wajar (minimal 35 kg).',
            'berat_badan.max' => 'Nilai berat badan tidak wajar (maksimal 180 kg).',
            'tekanan_darah.required' => 'Tekanan darah wajib diisi.',
            'tekanan_darah.regex' => 'Format tekanan darah harus sistol/diastol (contoh: 120/80).',
            'lila.required' => 'Pengukuran LiLA (Lingkar Lengan Atas) wajib diisi untuk penapisan KEK.',
            'lila.numeric' => 'Nilai LiLA harus berupa angka numerik.',
            'lila.min' => 'Nilai LiLA tidak wajar (minimal 15.0 cm).',
            'lila.max' => 'Nilai LiLA tidak wajar (maksimal 50.0 cm).',
            'hb.required' => 'Kadar hemoglobin (Hb) wajib diisi untuk penapisan anemia.',
            'hb.numeric' => 'Kadar hemoglobin (Hb) harus berupa angka numerik.',
            'hb.min' => 'Kadar hemoglobin (Hb) tidak wajar (minimal 4.0 g/dL).',
            'hb.max' => 'Kadar hemoglobin (Hb) tidak wajar (maksimal 20.0 g/dL).',
            'tfu.required' => 'Tinggi fundus uteri (TFU) wajib diisi.',
            'tfu.numeric' => 'Tinggi fundus uteri (TFU) harus berupa angka numerik.',
            'tfu.min' => 'Tinggi fundus (TFU) tidak wajar (minimal 5.0 cm).',
            'tfu.max' => 'Tinggi fundus (TFU) tidak wajar (maksimal 50.0 cm).',
            'djj.required' => 'Denyut jantung janin (DJJ) wajib diisi.',
            'djj.integer' => 'Denyut jantung janin (DJJ) harus berupa angka bulat.',
            'djj.min' => 'Denyut jantung janin (DJJ) tidak wajar (minimal 60 dpm).',
            'djj.max' => 'Denyut jantung janin (DJJ) tidak wajar (maksimal 220 dpm).',
            'catatan_klinis.required' => 'Catatan & rekomendasi klinis petugas wajib diisi.',
            'catatan_klinis.min' => 'Catatan klinis minimal 3 karakter.',
            'tgl_kontrol_berikutnya.required' => 'Tanggal jadwal kontrol berikutnya wajib diisi.',
            'tgl_kontrol_berikutnya.date' => 'Format tanggal kontrol berikutnya tidak valid.',
            'tgl_kontrol_berikutnya.after_or_equal' => 'Tanggal kontrol berikutnya tidak boleh lebih lampau dari tanggal pemeriksaan.',
        ]);

        // 2. Parsing Sistol dan Diastol
        $parts = explode('/', $validated['tekanan_darah']);
        $sistol = isset($parts[0]) ? (int) trim($parts[0]) : null;
        $diastol = isset($parts[1]) ? (int) trim($parts[1]) : null;

        $lila = (float) $validated['lila'];
        $hb = !empty($validated['hb']) ? (float) $validated['hb'] : null;
        $gestasi = (int) $validated['usia_gestasi_minggu'];

        // 3. Tentukan Trimester
        if ($gestasi <= 13) {
            $trimester = 1;
        } elseif ($gestasi <= 27) {
            $trimester = 2;
        } else {
            $trimester = 3;
        }

        // 4. Hitung Perubahan Berat Badan dibanding pemeriksaan sebelumnya yang bukan record ini
        $bbSekarang = (float) $validated['berat_badan'];
        $pemeriksaanSebelumnya = null;
        if ($kehamilan) {
            $pemeriksaanSebelumnya = PemeriksaanKehamilan::where('kehamilan_id', $kehamilan->id)
                ->where('id', '!=', $pemeriksaan->id)
                ->whereDate('tgl_periksa', '<=', $validated['tgl_periksa'])
                ->orderBy('tgl_periksa', 'desc')
                ->first();
        }

        $perubahanBb = null;
        if ($pemeriksaanSebelumnya) {
            $perubahanBb = round($bbSekarang - (float) $pemeriksaanSebelumnya->berat_badan, 2);
        } elseif ($kehamilan && $kehamilan->berat_badan_pra_hamil) {
            $perubahanBb = round($bbSekarang - (float) $kehamilan->berat_badan_pra_hamil, 2);
        }

        // 5. Evaluasi Ulang Klinis Standar Kemenkes RI & WHO
        $evaluasi = PemeriksaanKehamilan::evaluateKlinis($lila, $hb, $sistol, $diastol, $gestasi);

        // 6. Simpan Pembaruan
        $pemeriksaan->update([
            'tgl_periksa' => $validated['tgl_periksa'],
            'usia_gestasi_minggu' => $gestasi,
            'trimester' => $trimester,
            'berat_badan' => $bbSekarang,
            'perubahan_bb' => $perubahanBb,
            'tekanan_darah' => $validated['tekanan_darah'],
            'sistol' => $sistol,
            'diastol' => $diastol,
            'lila' => $lila,
            'hb' => $hb,
            'tfu' => !empty($validated['tfu']) ? (float) $validated['tfu'] : null,
            'djj' => !empty($validated['djj']) ? (int) $validated['djj'] : null,
            'status_kek' => $evaluasi['status_kek'],
            'status_anemia' => $evaluasi['status_anemia'],
            'status_tekanan_darah' => $evaluasi['status_tekanan_darah'],
            'kesimpulan_risiko' => $evaluasi['kesimpulan_risiko'],
            'catatan_klinis' => $validated['catatan_klinis'],
            'tgl_kontrol_berikutnya' => $validated['tgl_kontrol_berikutnya'],
        ]);

        // Sinkronkan ulang pengingat jadwal kontrol kehamilan saat rekam pemeriksaan diperbarui
        $pengingatService = app(PengingatPemeriksaanService::class);
        $pengingatService->sinkronisasiUntukPemeriksaan($pemeriksaan);
        $pengingatService->kirimPengingatJatuhTempo(null, $pemeriksaan->user_id);

        // PBI-040: Cek jika jadwal kontrol baru pada hasil edit mendekat
        if ($pemeriksaan->user_id && $pemeriksaan->tgl_kontrol_berikutnya) {
            NotifikasiService::sinkronkanNotifikasiJadwalKontrolUntukUser((int) $pemeriksaan->user_id);
        }

        $namaIbu = $pemeriksaan->ibu ? $pemeriksaan->ibu->name : 'Pasien';
        $pesanSukses = "Perubahan rekam pemeriksaan kehamilan untuk {$namaIbu} berhasil disimpan!";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $pesanSukses,
                'data' => $pemeriksaan,
            ]);
        }

        $redirectTarget = ($kehamilan && str_contains((string) url()->previous(), '/pemeriksaan-kehamilan/riwayat/'))
            ? redirect()->route('admin.pemeriksaan.riwayat', $kehamilan->id)
            : redirect()->route('admin.pemeriksaan.index');

        return $redirectTarget
            ->with('success', $pesanSukses)
            ->with('action', 'update');
    }

    /**
     * Hapus Rekam Pemeriksaan Kehamilan (PBI-015: Backend Delete).
     * URL: DELETE /admin/pemeriksaan-kehamilan/{id}
     */
    public function destroy(Request $request, int $id): RedirectResponse|JsonResponse
    {
        if ($denied = $this->authorizeNakesMutation($request, 'Penghapusan')) {
            return $denied;
        }

        $pemeriksaan = PemeriksaanKehamilan::with(['ibu', 'nakes'])->findOrFail($id);
        if (!$pemeriksaan->canBeModifiedBy(Auth::user())) {
            $ownerFaskes = $pemeriksaan->faskes_label !== '-' ? $pemeriksaan->faskes_label : 'Posyandu pencatat';
            $msg = "Akses ditolak. Data pemeriksaan ini dicatat oleh {$ownerFaskes}. Hanya tenaga kesehatan dari {$ownerFaskes} yang dapat menghapusnya.";
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $msg], 403);
            }
            return redirect()->route('admin.pemeriksaan.index')->withErrors(['error' => $msg]);
        }

        $namaIbu = $pemeriksaan->ibu ? $pemeriksaan->ibu->name : 'Ibu Hamil';
        $kehamilanId = $pemeriksaan->kehamilan_id;
        $pemeriksaan->delete();

        $pesanSukses = "Rekam pemeriksaan untuk {$namaIbu} berhasil dihapus.";

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'message' => $pesanSukses,
            ]);
        }

        $redirectTarget = ($kehamilanId && str_contains((string) url()->previous(), '/pemeriksaan-kehamilan/riwayat/'))
            ? redirect()->route('admin.pemeriksaan.riwayat', $kehamilanId)
            : redirect()->route('admin.pemeriksaan.index');

        return $redirectTarget
            ->with('success', $pesanSukses)
            ->with('action', 'delete');
    }

    /**
     * Unduh Rekapitulasi Data Pemeriksaan Kehamilan dalam format XLS / Spreadsheet.
     * URL: GET /admin/pemeriksaan-kehamilan/export-xls
     */
    public function exportXls(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login');
        }

        $this->ensureDemoPatients();

        $query = PemeriksaanKehamilan::with(['ibu', 'kehamilan', 'nakes'])
            ->orderBy('tgl_periksa', 'desc')
            ->orderBy('id', 'desc');

        if ($search = $request->input('search')) {
            $query->where(function ($q) use ($search) {
                $q->whereHas('ibu', function ($u) use ($search) {
                    $u->where('name', 'like', "%{$search}%")
                      ->orWhere('nik', 'like', "%{$search}%")
                      ->orWhere('no_kia', 'like', "%{$search}%");
                })->orWhereHas('kehamilan', function ($k) use ($search) {
                    $k->where('gravida', 'like', "%{$search}%");
                })->orWhere('catatan_klinis', 'like', "%{$search}%");
            });
        }

        $tab = $request->input('tab', 'semua');
        if ($tab === 'kek') {
            $query->whereIn('status_kek', ['risiko_kek', 'kek_berat']);
        } elseif ($tab === 'anemia') {
            $query->where('status_anemia', '!=', 'normal');
        } elseif ($tab === 'normal') {
            $query->where('status_kek', 'normal')->where('status_anemia', 'normal');
        } elseif ($tab === 'trimester_1') {
            $query->where('trimester', 1);
        } elseif ($tab === 'trimester_2') {
            $query->where('trimester', 2);
        } elseif ($tab === 'trimester_3') {
            $query->where('trimester', 3);
        }

        if ($filterRisiko = $request->input('filter_risiko')) {
            if ($filterRisiko === 'kek') {
                $query->whereIn('status_kek', ['risiko_kek', 'kek_berat']);
            } elseif ($filterRisiko === 'anemia') {
                $query->where('status_anemia', '!=', 'normal');
            } elseif ($filterRisiko === 'normal') {
                $query->where('status_kek', 'normal')->where('status_anemia', 'normal');
            } elseif ($filterRisiko === 'hipertensi') {
                $query->whereIn('status_tekanan_darah', ['pra_hipertensi', 'hipertensi']);
            }
        }

        if ($selectedKehamilanId = $request->input('kehamilan_id')) {
            $query->where('kehamilan_id', $selectedKehamilanId);
        }

        $records = $query->get();
        $filename = 'Rekap_Pemeriksaan_Kehamilan_' . date('Ymd_His') . '.xls';

        $output = '<html xmlns:o="urn:schemas-microsoft-com:office:office" xmlns:x="urn:schemas-microsoft-com:office:excel" xmlns="http://www.w3.org/TR/REC-html40">';
        $output .= '<head><meta http-equiv="Content-Type" content="text/html; charset=utf-8" />';
        $output .= '<!--[if gte mso 9]><xml><x:ExcelWorkbook><x:ExcelWorksheets><x:ExcelWorksheet><x:Name>Rekap Pemeriksaan ANC</x:Name><x:WorksheetOptions><x:DisplayGridlines/></x:WorksheetOptions></x:ExcelWorksheet></x:ExcelWorksheets></x:ExcelWorkbook></xml><![endif]-->';
        $output .= '<style>
            th { background-color: #0284c7; color: #ffffff; font-weight: bold; padding: 8px 12px; border: 1px solid #94a3b8; text-align: center; }
            td { padding: 6px 10px; border: 1px solid #cbd5e1; vertical-align: middle; }
            .text-center { text-align: center; }
        </style></head><body>';

        $output .= '<h2 style="margin-bottom: 2px;">REKAPITULASI DATA PEMERIKSAAN KEHAMILAN (ANC)</h2>';
        $output .= '<p style="margin-top: 0; font-size: 11pt; color: #475569;">NutriGrow - Portal Tenaga Kesehatan | Faskes: ' . htmlspecialchars(Auth::user()->faskes_name ?? 'Puskesmas Gambir') . ' | Tanggal Unduh: ' . date('d F Y, H:i') . ' WIB</p>';
        $output .= '<table border="1" cellpadding="5" cellspacing="0">';
        $output .= '<thead><tr>
            <th>No</th>
            <th>Tanggal Periksa</th>
            <th>Nama Ibu Hamil</th>
            <th>NIK</th>
            <th>No. KIA</th>
            <th>Status Gravida</th>
            <th>Usia Gestasi</th>
            <th>Trimester</th>
            <th>Berat Badan (kg)</th>
            <th>Tekanan Darah</th>
            <th>LiLA (cm)</th>
            <th>Status KEK</th>
            <th>Hb (g/dL)</th>
            <th>Status Anemia</th>
            <th>TFU (cm)</th>
            <th>DJJ (dpm)</th>
            <th>Kesimpulan Risiko</th>
            <th>Catatan &amp; Saran Klinis</th>
            <th>Kontrol Berikutnya</th>
            <th>Pemeriksa</th>
            <th>Fasilitas Kesehatan</th>
        </tr></thead><tbody>';

        $no = 1;
        foreach ($records as $item) {
            $ibuNama = $item->ibu ? $item->ibu->name : 'Ibu Hamil';
            $ibuNik = $item->ibu && $item->ibu->nik ? "'" . $item->ibu->nik : '-';
            $noKia = $item->ibu && $item->ibu->no_kia ? "'" . $item->ibu->no_kia : '-';
            $gravida = $item->kehamilan ? $item->kehamilan->gravida : '-';
            $tglPeriksa = $item->tgl_periksa ? $item->tgl_periksa->format('d/m/Y') : '-';
            $kontrolBerikutnya = $item->tgl_kontrol_berikutnya ? $item->tgl_kontrol_berikutnya->format('d/m/Y') : '-';
            $nakesNama = $item->nakes ? $item->nakes->name : (Auth::user()->name ?? 'Bidan Puskesmas');
            $faskes = $item->nakes && $item->nakes->faskes_name ? $item->nakes->faskes_name : (Auth::user()->faskes_name ?? 'Puskesmas');

            $statusKekLabel = $item->status_kek === 'normal' ? 'Normal (Nutrisi Cukup)' : 'Risiko KEK (LiLA < 23.5 cm)';
            $statusAnemiaLabel = $item->status_anemia === 'normal' ? 'Normal' : 'Anemia (Hb < 11.0 g/dL)';

            $output .= '<tr>';
            $output .= '<td class="text-center">' . $no++ . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($tglPeriksa) . '</td>';
            $output .= '<td><strong>' . htmlspecialchars($ibuNama) . '</strong></td>';
            $output .= '<td>' . htmlspecialchars($ibuNik) . '</td>';
            $output .= '<td>' . htmlspecialchars($noKia) . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($gravida) . '</td>';
            $output .= '<td class="text-center">' . $item->usia_gestasi_minggu . ' Minggu</td>';
            $output .= '<td class="text-center">Trimester ' . $item->trimester . '</td>';
            $output .= '<td class="text-center">' . number_format($item->berat_badan, 1, ',', '.') . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($item->tekanan_darah ?: '-') . '</td>';
            $output .= '<td class="text-center">' . number_format($item->lila, 1, ',', '.') . '</td>';
            $output .= '<td>' . htmlspecialchars($statusKekLabel) . '</td>';
            $output .= '<td class="text-center">' . number_format($item->hb, 1, ',', '.') . '</td>';
            $output .= '<td>' . htmlspecialchars($statusAnemiaLabel) . '</td>';
            $output .= '<td class="text-center">' . ($item->tfu ? number_format($item->tfu, 1, ',', '.') : '-') . '</td>';
            $output .= '<td class="text-center">' . ($item->djj ? $item->djj . ' dpm' : '-') . '</td>';
            $output .= '<td>' . htmlspecialchars($item->kesimpulan_risiko ?: 'Normal') . '</td>';
            $output .= '<td>' . htmlspecialchars($item->catatan_klinis ?: '-') . '</td>';
            $output .= '<td class="text-center">' . htmlspecialchars($kontrolBerikutnya) . '</td>';
            $output .= '<td>' . htmlspecialchars($nakesNama) . '</td>';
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

    /**
     * Dinonaktifkan: Data pasien menggunakan data riil dari database tanpa auto-seeding dummy.
     */
    protected function ensureDemoPatients(): void
    {
        // Sengaja dikosongkan agar data dummy tidak dibuat ulang secara otomatis.
    }
}

