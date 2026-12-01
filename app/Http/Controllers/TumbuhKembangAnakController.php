<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\RiwayatTumbuhKembang;
use App\Services\StatusGiziCalculator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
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
            $tgl          = Carbon::parse($r->tanggal_pemeriksaan);
            $tglRaw       = $tgl->format('Y-m-d');
            $umurSaatUkur = StatusGiziCalculator::hitungUmur($selectedAnak['tgl_lahir_raw'], $tglRaw);

            $giziCalc = StatusGiziCalculator::hitungStatusGizi(
                $umurSaatUkur['bulan'],
                (float) $r->berat_badan,
                (float) $r->tinggi_badan,
                $selectedAnak['jenis_kelamin']
            );

            $statusGizi = $giziCalc['status_pertumbuhan'];
            $statusType = $giziCalc['status_type'];

            $catatan[] = [
                'id'               => $r->id,
                'tanggal'          => $tgl->translatedFormat('d F Y'),
                'raw_date'         => $tglRaw,
                'usia'             => $umurSaatUkur['label'],
                'usia_bulan_num'   => $umurSaatUkur['bulan'],
                'status_badge'     => $statusGizi,
                'status_type'      => $statusType,
                'status_bb_u'      => $giziCalc['status_bb_u'],
                'status_tb_u'      => $giziCalc['status_tb_u'],
                'bb'               => number_format((float) $r->berat_badan, 1) . ' kg',
                'tb'               => number_format((float) $r->tinggi_badan, 1) . ' cm',
                'lk'               => $r->lingkar_kepala !== null ? number_format((float) $r->lingkar_kepala, 1) . ' cm' : '-',
                'lila'             => $r->lingkar_lengan_atas !== null ? number_format((float) $r->lingkar_lengan_atas, 1) . ' cm' : '-',
                'bb_num'           => (float) $r->berat_badan,
                'tb_num'           => (float) $r->tinggi_badan,
                'lk_num'           => $r->lingkar_kepala !== null ? (float) $r->lingkar_kepala : null,
                'lila_num'         => $r->lingkar_lengan_atas !== null ? (float) $r->lingkar_lengan_atas : null,
                'catatan'          => $r->catatan_klinis ?: $giziCalc['rekomendasi'],
                'tenaga_kesehatan' => $r->nama_nakes ?: ($r->nakes?->name ?? 'Tenaga Kesehatan'),
                'faskes'           => $r->faskes_label,
                'z_score_bb_u'     => $giziCalc['z_score_bb_u'] . ' (' . $giziCalc['status_bb_u'] . ')',
                'z_score_tb_u'     => $giziCalc['z_score_tb_u'] . ' (' . $giziCalc['status_tb_u'] . ')',
                'z_score_bb_tb'    => $giziCalc['z_score_bb_u'],
                'rekomendasi'      => $giziCalc['rekomendasi'],
                'referensi'        => $giziCalc['referensi'],
                'kpsp_status'      => $r->kpsp_status ?: 'Belum tercatat',
                'imunisasi'        => $r->imunisasi ?: '-',
                'vit_a'            => $r->vitamin_a ?: '-',
                'obat_cacing'      => $r->obat_cacing ?: '-',
            ];
        }

        return $catatan;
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
     * Susun titik data grafik pertumbuhan (urut kronologis dari terlama ke terbaru).
     */
    private function buildGrafikPertumbuhan(?array $selectedAnak, array $catatanPemantauan): array
    {
        if (!$selectedAnak || empty($catatanPemantauan)) {
            return [
                'labels'       => [],
                'berat_badan'  => ['anak' => [], 'who_median' => []],
                'tinggi_badan' => ['anak' => [], 'who_median' => []],
            ];
        }

        $grafikLabels = [];
        $grafikBB     = [];
        $grafikTB     = [];
        $grafikWHOBB  = [];
        $grafikWHOTB  = [];

        $catatanUrut = collect($catatanPemantauan)
            ->sortBy(fn ($item) => $item['raw_date'] . '-' . str_pad((string) $item['id'], 10, '0', STR_PAD_LEFT))
            ->values();

        foreach ($catatanUrut as $c) {
            $grafikLabels[] = $c['usia_bulan_num'] . ' Bln';
            $grafikBB[]     = $c['bb_num'];
            $grafikTB[]     = $c['tb_num'];
            $grafikWHOBB[]  = $this->getWhoMedianBB($c['usia_bulan_num'], $selectedAnak['jenis_kelamin']);
            $grafikWHOTB[]  = $this->getWhoMedianTB($c['usia_bulan_num'], $selectedAnak['jenis_kelamin']);
        }

        return [
            'labels'       => $grafikLabels,
            'berat_badan'  => ['anak' => $grafikBB, 'who_median' => $grafikWHOBB],
            'tinggi_badan' => ['anak' => $grafikTB, 'who_median' => $grafikWHOTB],
        ];
    }

    /**
     * Ambil median BB/U WHO sesuai jenis kelamin dan usia (bulan).
     */
    private function getWhoMedianBB(int $bulan, string $jenisKelamin): float
    {
        // Median BB perempuan & laki-laki WHO 2006 (bulan => median kg)
        $medianPerempuan = [
            0=>3.2,1=>4.2,2=>5.1,3=>5.8,4=>6.4,5=>6.9,6=>7.3,7=>7.6,8=>7.9,9=>8.2,
            10=>8.5,11=>8.7,12=>8.9,13=>9.2,14=>9.4,15=>9.6,16=>9.8,17=>10.0,18=>10.2,
            19=>10.4,20=>10.6,21=>10.9,22=>11.1,23=>11.3,24=>11.5,25=>11.7,26=>11.9,
            27=>12.1,28=>12.3,29=>12.5,30=>12.7,31=>12.9,32=>13.1,33=>13.3,34=>13.5,
            35=>13.7,36=>13.9,37=>14.1,38=>14.3,39=>14.5,40=>14.7,41=>14.9,42=>15.1,
            43=>15.3,44=>15.5,45=>15.7,46=>16.0,47=>16.2,48=>16.4,49=>16.6,50=>16.8,
            51=>17.1,52=>17.3,53=>17.5,54=>17.8,55=>18.0,56=>18.2,57=>18.5,58=>18.7,
            59=>18.9,60=>19.2
        ];
        $medianLaki = [
            0=>3.3,1=>4.5,2=>5.6,3=>6.4,4=>7.0,5=>7.5,6=>7.9,7=>8.3,8=>8.6,9=>8.9,
            10=>9.2,11=>9.4,12=>9.6,13=>9.9,14=>10.1,15=>10.3,16=>10.5,17=>10.7,18=>10.9,
            19=>11.1,20=>11.3,21=>11.5,22=>11.8,23=>12.0,24=>12.2,25=>12.4,26=>12.5,
            27=>12.7,28=>12.9,29=>13.1,30=>13.3,31=>13.5,32=>13.7,33=>13.8,34=>14.0,
            35=>14.2,36=>14.3,37=>14.5,38=>14.7,39=>14.9,40=>15.1,41=>15.3,42=>15.5,
            43=>15.7,44=>15.8,45=>16.0,46=>16.2,47=>16.4,48=>16.6,49=>16.8,50=>17.0,
            51=>17.2,52=>17.4,53=>17.5,54=>17.7,55=>17.9,56=>18.1,57=>18.3,58=>18.5,
            59=>18.7,60=>18.9
        ];
        $b = min(60, max(0, $bulan));
        $tabel = stripos($jenisKelamin, 'laki') !== false ? $medianLaki : $medianPerempuan;
        return $tabel[$b] ?? 12.0;
    }

    /**
     * Ambil median TB/U WHO sesuai jenis kelamin dan usia (bulan).
     */
    private function getWhoMedianTB(int $bulan, string $jenisKelamin): float
    {
        $medianPerempuan = [
            0=>49.1,1=>53.7,2=>57.1,3=>59.8,4=>62.1,5=>64.0,6=>65.7,7=>67.3,8=>68.7,9=>70.1,
            10=>71.5,11=>72.8,12=>74.0,13=>75.2,14=>76.4,15=>77.5,16=>78.6,17=>79.7,18=>80.7,
            19=>81.7,20=>82.7,21=>83.7,22=>84.6,23=>85.5,24=>86.4,25=>87.4,26=>88.3,27=>89.1,
            28=>89.9,29=>90.7,30=>91.5,31=>92.4,32=>93.2,33=>94.0,34=>94.7,35=>95.5,36=>96.1,
            37=>96.9,38=>97.6,39=>98.4,40=>99.1,41=>99.9,42=>100.6,43=>101.4,44=>102.1,
            45=>102.9,46=>103.6,47=>104.3,48=>105.0,49=>105.8,50=>106.5,51=>107.2,52=>107.9,
            53=>108.7,54=>109.4,55=>110.1,56=>110.8,57=>111.5,58=>112.2,59=>112.9,60=>113.6
        ];
        $medianLaki = [
            0=>49.9,1=>54.7,2=>58.4,3=>61.4,4=>63.9,5=>65.9,6=>67.6,7=>69.2,8=>70.6,9=>72.0,
            10=>73.3,11=>74.5,12=>75.7,13=>76.9,14=>78.0,15=>79.1,16=>80.2,17=>81.2,18=>82.3,
            19=>83.2,20=>84.2,21=>85.1,22=>86.0,23=>86.9,24=>87.8,25=>88.0,26=>88.8,27=>89.6,
            28=>90.4,29=>91.2,30=>91.9,31=>92.7,32=>93.4,33=>94.2,34=>94.9,35=>95.6,36=>96.1,
            37=>96.9,38=>97.6,39=>98.4,40=>99.1,41=>99.7,42=>100.4,43=>101.1,44=>101.8,
            45=>102.5,46=>103.2,47=>103.8,48=>104.5,49=>105.2,50=>105.8,51=>106.5,52=>107.1,
            53=>107.8,54=>108.4,55=>109.1,56=>109.7,57=>110.4,58=>111.0,59=>111.7,60=>112.0
        ];
        $b = min(60, max(0, $bulan));
        $tabel = stripos($jenisKelamin, 'laki') !== false ? $medianLaki : $medianPerempuan;
        return $tabel[$b] ?? 85.0;
    }
}
