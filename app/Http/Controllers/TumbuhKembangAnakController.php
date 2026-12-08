<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\RiwayatTumbuhKembang;
use App\Services\StatusGiziCalculator;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;
use Carbon\Carbon;

class TumbuhKembangAnakController extends Controller
{
    /**
     * Menampilkan halaman Riwayat Pengukuran dan Status Gizi Anak (PBI-034 / F-12).
     * Aktor: Orang Tua Balita (mode baca / read-only).
     */
    public function index(Request $request)
    {
        $user     = Auth::user();
        $userName = $user ? $user->name : 'Orang Tua';
        $userId   = $user ? 'NGW-' . str_pad($user->id, 5, '0', STR_PAD_LEFT) . '-JKT' : '-';

        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
        $today          = Carbon::now()->format('Y-m-d');
        $sortOrder      = strtolower((string) $request->query('sort', 'desc')) === 'asc' ? 'asc' : 'desc';

        // 1. Ambil daftar anak milik orang tua yang login (strict user_id scope)
        $anakList = $this->getDaftarAnakPengguna($user, $today);

        $selectedAnakId = $request->query('anak_id');
        $selectedAnak   = !empty($anakList)
            ? (collect($anakList)->firstWhere('id', (int) $selectedAnakId) ?? $anakList[0])
            : null;

        // 2. Query riwayat pengukuran berdasarkan anak terpilih, diurutkan menurut tanggal pengukuran
        $catatanPemantauan = $selectedAnak
            ? $this->getRiwayatPengukuranAnak($selectedAnak, $sortOrder)
            : [];

        // 3. Ringkasan 4 kartu metrik utama (selalu mengambil pengukuran paling baru)
        $terbaru         = $this->ambilPengukuranTerbaru($catatanPemantauan);
        $ringkasanMetrik = $this->buildRingkasanMetrik($selectedAnak, $terbaru);

        // 4. Data grafik pertumbuhan (selalu urut kronologis terlama -> terbaru)
        $grafikPertumbuhan = $this->buildGrafikPertumbuhan($selectedAnak, $catatanPemantauan);

        // 5. Opsi filter periode tahun dinamis & faskes header
        $tahunOptions = collect($catatanPemantauan)
            ->map(fn ($item) => substr((string) $item['raw_date'], 0, 4))
            ->filter(fn ($year) => preg_match('/^\d{4}$/', $year))
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        $sixMonthsAgoDate = Carbon::now()->subMonths(6)->format('Y-m-d');
        $faskesHeader     = ($terbaru && !empty($terbaru['faskes']) && $terbaru['faskes'] !== '-')
            ? $terbaru['faskes']
            : 'Posyandu & Puskesmas Jejaring';

        return view('DashboardPengguna.tumbuh-kembang-anak', compact(
            'user',
            'userName',
            'userId',
            'tanggalHariIni',
            'anakList',
            'selectedAnak',
            'ringkasanMetrik',
            'grafikPertumbuhan',
            'catatanPemantauan',
            'sortOrder',
            'tahunOptions',
            'sixMonthsAgoDate',
            'faskesHeader'
        ));
    }

    /**
     * Menampilkan halaman Detail Hasil Pengukuran Anak (PBI-036 / F-12).
     * URL: GET /tumbuh-kembang-anak/{id}
     * Aktor: Orang Tua Balita (hanya untuk anak milik akun sendiri).
     */
    public function show(int $id): View|JsonResponse
    {
        $user     = Auth::user();
        $userName = $user ? $user->name : 'Orang Tua';
        $userId   = $user ? 'NGW-' . str_pad($user->id, 5, '0', STR_PAD_LEFT) . '-JKT' : '-';

        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
        $today          = Carbon::now()->format('Y-m-d');

        // 1. Ambil detail pengukuran berdasarkan ID beserta data anak & pemeriksa
        $riwayat = RiwayatTumbuhKembang::with(['anak', 'nakes'])->findOrFail($id);

        // 2. AC #2: Batasi akses detail hanya untuk orang tua pemilik data anak
        if (!$riwayat->anak || !$user || (int) $riwayat->anak->user_id !== (int) $user->id) {
            abort(403, 'Akses ditolak. Anda hanya berhak melihat detail hasil pengukuran anak milik akun keluarga Anda sendiri.');
        }

        $anakModel   = $riwayat->anak;
        $tglLahirRaw = $anakModel->tanggal_lahir ? $anakModel->tanggal_lahir->format('Y-m-d') : $today;

        $anak = [
            'id'            => $anakModel->id,
            'nama'          => $anakModel->nama,
            'nik'           => $anakModel->nik ?? '-',
            'jenis_kelamin' => $anakModel->jenis_kelamin,
            'tanggal_lahir' => $anakModel->tanggal_lahir
                ? $anakModel->tanggal_lahir->translatedFormat('d F Y')
                : '-',
            'tgl_lahir_raw' => $tglLahirRaw,
        ];

        $detail = $this->formatMeasurementItem($riwayat, $tglLahirRaw, (string) $anakModel->jenis_kelamin);
        $whoRef = StatusGiziCalculator::getWhoReferenceBands((int) $detail['usia_bulan_num'], (string) $anakModel->jenis_kelamin);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'anak'    => $anak,
                'data'    => $detail,
                'who_ref' => $whoRef,
            ]);
        }

        return view('DashboardPengguna.tumbuh-kembang-detail', compact(
            'user',
            'userName',
            'userId',
            'tanggalHariIni',
            'anak',
            'detail',
            'whoRef'
        ));
    }

    /**
     * Ambil daftar anak milik pengguna (orang tua balita) dari tabel anaks.
     */
    private function getDaftarAnakPengguna($user, string $today): array
    {
        if (!Schema::hasTable('anaks') || !$user) {
            return [];
        }

        $dbAnaks = Anak::where('user_id', $user->id)
            ->orderBy('tanggal_lahir', 'desc')
            ->get();

        $anakList = [];
        foreach ($dbAnaks as $a) {
            $tglLahir = $a->tanggal_lahir ? $a->tanggal_lahir->format('Y-m-d') : $today;
            $umurData = StatusGiziCalculator::hitungUmur($tglLahir, $today);

            $anakList[] = [
                'id'            => $a->id,
                'nama'          => $a->nama,
                'usia'          => $umurData['label'],
                'usia_bulan'    => $umurData['bulan'],
                'nik'           => $a->nik ?? '-',
                'jenis_kelamin' => $a->jenis_kelamin,
                'tanggal_lahir' => $a->tanggal_lahir
                    ? $a->tanggal_lahir->translatedFormat('d F Y')
                    : '-',
                'tgl_lahir_raw' => $tglLahir,
                'status_gizi'   => $a->status_gizi ?? null,
            ];
        }

        return $anakList;
    }

    /**
     * Query riwayat pengukuran berdasarkan anak terpilih, terurut berdasarkan tanggal pengukuran.
     */
    private function getRiwayatPengukuranAnak(array $selectedAnak, string $sortOrder): array
    {
        if (!Schema::hasTable('riwayat_tumbuh_kembang')) {
            return [];
        }

        $dbRiwayat = RiwayatTumbuhKembang::with('nakes')
            ->where('anak_id', $selectedAnak['id'])
            ->orderBy('tanggal_pemeriksaan', $sortOrder)
            ->orderBy('id', $sortOrder)
            ->get();

        $catatan = [];
        foreach ($dbRiwayat as $r) {
            $catatan[] = $this->formatMeasurementItem(
                $r,
                (string) $selectedAnak['tgl_lahir_raw'],
                (string) $selectedAnak['jenis_kelamin']
            );
        }

        return $catatan;
    }

    /**
     * Format satu catatan pengukuran beserta hasil perhitungan umur & status gizi (Permenkes No.2/2020).
     */
    private function formatMeasurementItem(RiwayatTumbuhKembang $r, string $tglLahirRaw, string $jenisKelamin): array
    {
        $tgl          = Carbon::parse($r->tanggal_pemeriksaan);
        $tglRaw       = $tgl->format('Y-m-d');
        $umurSaatUkur = StatusGiziCalculator::hitungUmur($tglLahirRaw, $tglRaw);

        $giziCalc = StatusGiziCalculator::hitungStatusGizi(
            $umurSaatUkur['bulan'],
            (float) $r->berat_badan,
            (float) $r->tinggi_badan,
            $jenisKelamin
        );

        return [
            'id'                 => $r->id,
            'tanggal'            => $tgl->translatedFormat('d F Y'),
            'raw_date'           => $tglRaw,
            'usia'               => $umurSaatUkur['label'],
            'usia_bulan_num'     => $umurSaatUkur['bulan'],
            'status_badge'       => $giziCalc['status_pertumbuhan'],
            'status_type'        => $giziCalc['status_type'],
            'status_bb_u'        => $giziCalc['status_bb_u'],
            'status_tb_u'        => $giziCalc['status_tb_u'],
            'z_score_bb_u_raw'   => $giziCalc['z_score_bb_u'],
            'z_score_tb_u_raw'   => $giziCalc['z_score_tb_u'],
            'bb'                 => number_format((float) $r->berat_badan, 1) . ' kg',
            'tb'                 => number_format((float) $r->tinggi_badan, 1) . ' cm',
            'lk'                 => $r->lingkar_kepala !== null ? number_format((float) $r->lingkar_kepala, 1) . ' cm' : '-',
            'lila'               => $r->lingkar_lengan_atas !== null ? number_format((float) $r->lingkar_lengan_atas, 1) . ' cm' : '-',
            'bb_num'             => (float) $r->berat_badan,
            'tb_num'             => (float) $r->tinggi_badan,
            'lk_num'             => $r->lingkar_kepala !== null ? (float) $r->lingkar_kepala : null,
            'lila_num'           => $r->lingkar_lengan_atas !== null ? (float) $r->lingkar_lengan_atas : null,
            'catatan'            => $r->catatan_klinis ?: $giziCalc['rekomendasi'],
            'tenaga_kesehatan'   => $r->nama_nakes ?: ($r->nakes?->name ?? 'Tenaga Kesehatan'),
            'faskes'             => $r->faskes_label,
            'z_score_bb_u'       => $giziCalc['z_score_bb_u'] . ' (' . $giziCalc['status_bb_u'] . ')',
            'z_score_tb_u'       => $giziCalc['z_score_tb_u'] . ' (' . $giziCalc['status_tb_u'] . ')',
            'z_score_bb_tb'      => $giziCalc['z_score_bb_u'],
            'rekomendasi'        => $giziCalc['rekomendasi'],
            'referensi'          => $giziCalc['referensi'],
            'kpsp_status'        => $r->kpsp_status ?: 'Belum tercatat',
            'imunisasi'          => $r->imunisasi ?: '-',
            'vit_a'              => $r->vitamin_a ?: '-',
            'obat_cacing'        => $r->obat_cacing ?: '-',
        ];
    }

    /**
     * Ambil catatan pengukuran paling baru terlepas dari urutan tampilan saat ini.
     */
    private function ambilPengukuranTerbaru(array $catatanPemantauan): ?array
    {
        if (empty($catatanPemantauan)) {
            return null;
        }

        return collect($catatanPemantauan)
            ->sortByDesc(fn ($item) => $item['raw_date'] . '-' . str_pad((string) $item['id'], 10, '0', STR_PAD_LEFT))
            ->first();
    }

    /**
     * Susun data 4 kartu ringkasan metrik anak.
     */
    private function buildRingkasanMetrik(?array $selectedAnak, ?array $terbaru): array
    {
        if (!$selectedAnak) {
            return [
                'usia_terkini' => [
                    'nilai'       => '-',
                    'label'       => 'Usia Terkini',
                    'status'      => 'Belum Ada Data Anak',
                    'status_type' => 'neutral',
                ],
                'pemeriksaan_terakhir' => [
                    'nilai'  => '-',
                    'label'  => 'Pemeriksaan Terakhir',
                    'faskes' => 'Data belum tersedia',
                ],
                'berat_badan' => [
                    'nilai'       => '-',
                    'satuan'      => '',
                    'label'       => 'Berat Badan (BB)',
                    'z_score'     => '-',
                    'keterangan'  => 'Data belum tersedia',
                    'status_type' => 'neutral',
                ],
                'tinggi_badan' => [
                    'nilai'       => '-',
                    'satuan'      => '',
                    'label'       => 'Tinggi Badan (TB)',
                    'z_score'     => '-',
                    'keterangan'  => 'Data belum tersedia',
                    'status_type' => 'neutral',
                ],
            ];
        }

        if (!$terbaru) {
            return [
                'usia_terkini' => [
                    'nilai'       => $selectedAnak['usia'],
                    'label'       => 'Usia Terkini',
                    'status'      => 'Belum Ada Pengukuran',
                    'status_type' => 'neutral',
                ],
                'pemeriksaan_terakhir' => [
                    'nilai'  => 'Belum Ada',
                    'label'  => 'Pemeriksaan Terakhir',
                    'faskes' => 'Belum ada catatan pengukuran',
                ],
                'berat_badan' => [
                    'nilai'       => '-',
                    'satuan'      => '',
                    'label'       => 'Berat Badan (BB)',
                    'z_score'     => '-',
                    'keterangan'  => 'Data belum tersedia',
                    'status_type' => 'neutral',
                ],
                'tinggi_badan' => [
                    'nilai'       => '-',
                    'satuan'      => '',
                    'label'       => 'Tinggi Badan (TB)',
                    'z_score'     => '-',
                    'keterangan'  => 'Data belum tersedia',
                    'status_type' => 'neutral',
                ],
            ];
        }

        return [
            'usia_terkini' => [
                'nilai'       => $selectedAnak['usia'],
                'label'       => 'Usia Terkini',
                'status'      => $terbaru['status_badge'],
                'status_type' => $terbaru['status_type'],
            ],
            'pemeriksaan_terakhir' => [
                'nilai'  => $terbaru['tanggal'],
                'label'  => 'Pemeriksaan Terakhir',
                'faskes' => $terbaru['faskes'] ?? '-',
            ],
            'berat_badan' => [
                'nilai'       => number_format((float) $terbaru['bb_num'], 1),
                'satuan'      => 'kg',
                'label'       => 'Berat Badan (BB)',
                'z_score'     => explode(' (', $terbaru['z_score_bb_u'])[0] ?? '-',
                'keterangan'  => $terbaru['status_bb_u'] ?? '-',
                'status_type' => $terbaru['status_type'],
            ],
            'tinggi_badan' => [
                'nilai'       => number_format((float) $terbaru['tb_num'], 1),
                'satuan'      => 'cm',
                'label'       => 'Tinggi Badan (TB)',
                'z_score'     => explode(' (', $terbaru['z_score_tb_u'])[0] ?? '-',
                'keterangan'  => $terbaru['status_tb_u'] ?? '-',
                'status_type' => $terbaru['status_type'],
            ],
        ];
    }

    /**
     * Susun titik data grafik pertumbuhan beserta pita kurva standar WHO (0 SD, ±2 SD, -3 SD)
     * serta status pertumbuhan untuk BB/U dan TB/U (PBI-035).
     */
    private function buildGrafikPertumbuhan(?array $selectedAnak, array $catatanPemantauan): array
    {
        if (!$selectedAnak || empty($catatanPemantauan)) {
            return [
                'labels'        => [],
                'tanggal'       => [],
                'berat_badan'   => [
                    'anak'        => [],
                    'who_median'  => [],
                    'who_minus2sd'=> [],
                    'who_minus3sd'=> [],
                    'who_plus2sd' => [],
                    'status_list' => [],
                    'status_label'=> 'Data belum tersedia',
                    'status_type' => 'neutral',
                    'z_score'     => '-',
                ],
                'tinggi_badan'  => [
                    'anak'        => [],
                    'who_median'  => [],
                    'who_minus2sd'=> [],
                    'who_minus3sd'=> [],
                    'who_plus2sd' => [],
                    'status_list' => [],
                    'status_label'=> 'Data belum tersedia',
                    'status_type' => 'neutral',
                    'z_score'     => '-',
                ],
                'status_keseluruhan' => 'Belum Ada Pengukuran',
                'status_type'        => 'neutral',
                'rekomendasi'        => '',
            ];
        }

        $grafikLabels   = [];
        $grafikTanggal  = [];
        $bbAnak         = [];
        $bbMedian       = [];
        $bbMinus2SD     = [];
        $bbMinus3SD     = [];
        $bbPlus2SD      = [];
        $bbStatusList   = [];

        $tbAnak         = [];
        $tbMedian       = [];
        $tbMinus2SD     = [];
        $tbMinus3SD     = [];
        $tbPlus2SD      = [];
        $tbStatusList   = [];

        $catatanUrut = collect($catatanPemantauan)
            ->sortBy(fn ($item) => $item['raw_date'] . '-' . str_pad((string) $item['id'], 10, '0', STR_PAD_LEFT))
            ->values();

        foreach ($catatanUrut as $c) {
            $who = StatusGiziCalculator::getWhoReferenceBands(
                (int) $c['usia_bulan_num'],
                (string) $selectedAnak['jenis_kelamin']
            );

            $grafikLabels[]  = $c['usia_bulan_num'] . ' Bln';
            $grafikTanggal[] = $c['tanggal'];

            $bbAnak[]       = $c['bb_num'];
            $bbMedian[]     = $who['berat_badan']['median'];
            $bbMinus2SD[]   = $who['berat_badan']['minus_2sd'];
            $bbMinus3SD[]   = $who['berat_badan']['minus_3sd'];
            $bbPlus2SD[]    = $who['berat_badan']['plus_2sd'];
            $bbStatusList[] = $c['status_bb_u'];

            $tbAnak[]       = $c['tb_num'];
            $tbMedian[]     = $who['tinggi_badan']['median'];
            $tbMinus2SD[]   = $who['tinggi_badan']['minus_2sd'];
            $tbMinus3SD[]   = $who['tinggi_badan']['minus_3sd'];
            $tbPlus2SD[]    = $who['tinggi_badan']['plus_2sd'];
            $tbStatusList[] = $c['status_tb_u'];
        }

        $terbaru = $catatanUrut->last();
        $bbZ     = explode(' (', $terbaru['z_score_bb_u'])[0] ?? '-';
        $tbZ     = explode(' (', $terbaru['z_score_tb_u'])[0] ?? '-';

        return [
            'labels'       => $grafikLabels,
            'tanggal'      => $grafikTanggal,
            'berat_badan'  => [
                'anak'         => $bbAnak,
                'who_median'   => $bbMedian,
                'who_minus2sd' => $bbMinus2SD,
                'who_minus3sd' => $bbMinus3SD,
                'who_plus2sd'  => $bbPlus2SD,
                'status_list'  => $bbStatusList,
                'status_label' => $terbaru['status_bb_u'],
                'status_type'  => $this->resolveIndikatorStatusType($terbaru['status_bb_u']),
                'z_score'      => $bbZ,
            ],
            'tinggi_badan' => [
                'anak'         => $tbAnak,
                'who_median'   => $tbMedian,
                'who_minus2sd' => $tbMinus2SD,
                'who_minus3sd' => $tbMinus3SD,
                'who_plus2sd'  => $tbPlus2SD,
                'status_list'  => $tbStatusList,
                'status_label' => $terbaru['status_tb_u'],
                'status_type'  => $this->resolveIndikatorStatusType($terbaru['status_tb_u']),
                'z_score'      => $tbZ,
            ],
            'status_keseluruhan' => $terbaru['status_badge'],
            'status_type'        => $terbaru['status_type'],
            'rekomendasi'        => $terbaru['rekomendasi'] ?? '',
        ];
    }

    /**
     * Tentukan tipe warna status untuk indikator BB/U atau TB/U pada grafik.
     */
    private function resolveIndikatorStatusType(string $label): string
    {
        $lower = strtolower($label);
        if (str_contains($lower, 'buruk') || str_contains($lower, 'sangat pendek')) {
            return 'danger';
        }
        if (str_contains($lower, 'kurang') || str_contains($lower, 'pendek')) {
            return 'warning';
        }
        if (str_contains($lower, 'lebih') || str_contains($lower, 'tinggi')) {
            return 'info';
        }
        return 'normal';
    }
}
