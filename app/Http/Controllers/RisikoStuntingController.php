<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\InformasiNutrisi;
use App\Services\StatusGiziCalculator;
use App\Services\StuntingRiskCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class RisikoStuntingController extends Controller
{
    /**
     * Tampilkan halaman Lihat Kategori Risiko Stunting Anak (PBI-046).
     */
    public function index(Request $request)
    {
        $context = $this->resolveUserChildrenAndSelected($request);

        if (!$context['selectedAnak']) {
            return view('DashboardPengguna.risiko-stunting', [
                'user'              => $context['user'],
                'namaKeluarga'      => $context['namaKeluarga'],
                'tanggalHariIni'    => $context['tanggalHariIni'],
                'faskesInfo'        => $context['faskesInfo'],
                'anaks'             => collect(),
                'selectedAnak'      => null,
                'assessment'        => null,
                'rentang'           => 'semua',
                'grafikPertumbuhan' => null,
            ]);
        }

        $selectedAnak = $context['selectedAnak'];
        $riwayats     = $selectedAnak->riwayatTumbuhKembang;
        $assessment   = StuntingRiskCalculator::evaluasiRisiko($selectedAnak, $riwayats);

        // PBI-048: Kirim notifikasi peringatan dini bila risiko sedang (waspada) atau tinggi terdeteksi
        StuntingRiskCalculator::kirimPeringatanJikaBerisiko($selectedAnak, $assessment);

        $rentang = $request->query('rentang', 'semua');
        if (!in_array($rentang, ['6_bulan', '1_tahun', 'semua'], true)) {
            $rentang = 'semua';
        }

        $grafikPertumbuhan = $this->buildGrafikPertumbuhan($selectedAnak, $riwayats, $rentang);

        return view('DashboardPengguna.risiko-stunting', [
            'user'              => $context['user'],
            'namaKeluarga'      => $context['namaKeluarga'],
            'tanggalHariIni'    => $context['tanggalHariIni'],
            'faskesInfo'        => $context['faskesInfo'],
            'anaks'             => $context['anaks'],
            'selectedAnak'      => $selectedAnak,
            'assessment'        => $assessment,
            'rentang'           => $rentang,
            'grafikPertumbuhan' => $grafikPertumbuhan,
        ]);
    }

    /**
     * Tampilkan halaman detail hasil penilaian risiko, alasan, & saran tindak lanjut (PBI-047).
     */
    public function detail(Request $request, ?int $anak = null)
    {
        $context = $this->resolveUserChildrenAndSelected($request, $anak);
        $selectedAnak = $context['selectedAnak'];

        if (!$selectedAnak) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json([
                    'success'                    => false,
                    'message'                    => 'Data anak belum tersedia. Silakan tambahkan data anak terlebih dahulu.',
                    'keterangan_peringatan_dini' => StuntingRiskCalculator::getKeteranganPeringatanDini(),
                ], 404);
            }

            return view('DashboardPengguna.risiko-stunting-detail', [
                'user'                     => $context['user'],
                'namaKeluarga'             => $context['namaKeluarga'],
                'tanggalHariIni'           => $context['tanggalHariIni'],
                'faskesInfo'               => $context['faskesInfo'],
                'anaks'                    => collect(),
                'selectedAnak'             => null,
                'assessment'               => null,
                'rekomendasiNutrisi'       => collect(),
                'keteranganPeringatanDini' => StuntingRiskCalculator::getKeteranganPeringatanDini(),
            ]);
        }

        $assessment = StuntingRiskCalculator::evaluasiRisiko(
            $selectedAnak,
            $selectedAnak->riwayatTumbuhKembang
        );

        // PBI-048: Kirim notifikasi peringatan dini bila risiko sedang (waspada) atau tinggi terdeteksi
        StuntingRiskCalculator::kirimPeringatanJikaBerisiko($selectedAnak, $assessment);

        $rekomendasiNutrisi = $this->getRelevantNutritionRecommendations($assessment['kategori_key']);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success'                    => true,
                'anak'                       => [
                    'id'            => $selectedAnak->id,
                    'nama'          => $selectedAnak->nama,
                    'usia'          => $selectedAnak->usia_formatted,
                    'jenis_kelamin' => $selectedAnak->jenis_kelamin,
                ],
                'kategori_risiko'            => $assessment['kategori_label'],
                'kategori_key'               => $assessment['kategori_key'],
                'alasan_penilaian'           => $assessment['alasan_penilaian'],
                'saran_tindak_lanjut'        => $assessment['saran_tindak_lanjut'],
                'keterangan_peringatan_dini' => $assessment['keterangan_peringatan_dini'],
                'rekomendasi_nutrisi'        => $rekomendasiNutrisi,
            ]);
        }

        return view('DashboardPengguna.risiko-stunting-detail', [
            'user'                     => $context['user'],
            'namaKeluarga'             => $context['namaKeluarga'],
            'tanggalHariIni'           => $context['tanggalHariIni'],
            'faskesInfo'               => $context['faskesInfo'],
            'anaks'                    => $context['anaks'],
            'selectedAnak'             => $selectedAnak,
            'assessment'               => $assessment,
            'rekomendasiNutrisi'       => $rekomendasiNutrisi,
            'keteranganPeringatanDini' => $assessment['keterangan_peringatan_dini'],
        ]);
    }

    /**
     * Ambil daftar anak milik pengguna aktif beserta anak yang dipilih.
     */
    private function resolveUserChildrenAndSelected(Request $request, ?int $routeAnakId = null): array
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        Carbon::setLocale('id');

        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
        $namaKeluarga   = $user?->name ?: 'Keluarga NutriGrow';
        $faskesInfo     = 'Posyandu Mawar 1 & Puskesmas Sejahtera';

        $anaks = Anak::with([
            'kehamilan.pemeriksaans' => function ($q) {
                $q->orderBy('tgl_periksa', 'desc');
            },
            'riwayatTumbuhKembang' => function ($q) {
                $q->orderBy('tanggal_pemeriksaan', 'desc')->orderBy('id', 'desc');
            },
        ])
            ->where('user_id', $user->id)
            ->orderBy('tanggal_lahir', 'desc')
            ->get();

        $selectedId = $routeAnakId ?? $request->query('anak_id');
        $selectedAnak = null;

        if ($anaks->isNotEmpty()) {
            $selectedAnak = $selectedId
                ? ($anaks->firstWhere('id', (int) $selectedId) ?? $anaks->first())
                : $anaks->first();
        }

        return [
            'user'           => $user,
            'namaKeluarga'   => $namaKeluarga,
            'tanggalHariIni' => $tanggalHariIni,
            'faskesInfo'     => $faskesInfo,
            'anaks'          => $anaks,
            'selectedAnak'   => $selectedAnak,
        ];
    }

    /**
     * Ambil rekomendasi nutrisi terkait dari katalog InformasiNutrisi bila tersedia.
     */
    private function getRelevantNutritionRecommendations(string $kategoriKey)
    {
        if (!Schema::hasTable('informasi_nutrisis')) {
            return collect();
        }

        $query = InformasiNutrisi::query();

        if ($kategoriKey === StuntingRiskCalculator::KATEGORI_RISIKO_TINGGI) {
            $query->where(function ($q) {
                $q->where('kategori_kondisi', 'Pencegahan Stunting')
                    ->orWhere('kategori_fase', 'Tumbuh Kembang Anak');
            });
        } else {
            $query->whereIn('kategori_fase', ['Tumbuh Kembang Anak', 'Ibu Menyusui']);
        }

        $items = $query->orderBy('created_at', 'desc')->take(3)->get();

        if ($items->isEmpty()) {
            $items = InformasiNutrisi::orderBy('created_at', 'desc')->take(3)->get();
        }

        return $items;
    }

    /**
     * Susun data kurva pertumbuhan BB/U & PB/TB/U terhadap standar WHO 2006.
     */
    private function buildGrafikPertumbuhan(Anak $anak, $riwayats, string $rentang): array
    {
        $filtered = $riwayats->filter(function ($item) {
            return (float) $item->berat_badan > 0 && (float) $item->tinggi_badan > 0;
        });

        if ($rentang === '6_bulan') {
            $cutoff = Carbon::now()->subMonths(6)->startOfDay();
            $recent = $filtered->filter(fn ($r) => $r->tanggal_pemeriksaan && Carbon::parse($r->tanggal_pemeriksaan)->gte($cutoff));
            $filtered = $recent->isNotEmpty() ? $recent : $filtered->take(6);
        } elseif ($rentang === '1_tahun') {
            $cutoff = Carbon::now()->subYear()->startOfDay();
            $recent = $filtered->filter(fn ($r) => $r->tanggal_pemeriksaan && Carbon::parse($r->tanggal_pemeriksaan)->gte($cutoff));
            $filtered = $recent->isNotEmpty() ? $recent : $filtered->take(12);
        }

        $chronological = $filtered->sortBy(function ($item) {
            return ($item->tanggal_pemeriksaan ? $item->tanggal_pemeriksaan->format('Y-m-d') : '0000-00-00')
                . '-' . str_pad((string) $item->id, 6, '0', STR_PAD_LEFT);
        })->values();

        $labels      = [];
        $bbAnak      = [];
        $bbMedian    = [];
        $bbSd2Neg    = [];
        $bbSd2Pos    = [];
        $tbAnak      = [];
        $tbMedian    = [];
        $tbStunting  = [];
        $tbSd2Pos    = [];

        $tglLahir = $anak->tanggal_lahir ? $anak->tanggal_lahir->format('Y-m-d') : null;
        $jenisKelamin = $anak->jenis_kelamin ?? 'Perempuan';

        foreach ($chronological as $idx => $item) {
            $usiaBulan = $item->usia_bulan ?? 0;
            if ($tglLahir && $item->tanggal_pemeriksaan) {
                $umur = StatusGiziCalculator::hitungUmur($tglLahir, $item->tanggal_pemeriksaan->format('Y-m-d'));
                $usiaBulan = $umur['bulan'];
            }

            $isLast = $idx === ($chronological->count() - 1);
            $labels[] = $usiaBulan . ' Bln' . ($isLast ? ' (Terbaru)' : '');

            $who = StatusGiziCalculator::getWhoReference((int) $usiaBulan, $jenisKelamin);

            $bbAnak[]   = round((float) $item->berat_badan, 2);
            $bbMedian[] = $who['bb_u']['median'];
            $bbSd2Neg[] = $who['bb_u']['sd2_neg'];
            $bbSd2Pos[] = $who['bb_u']['sd2_pos'];

            $tbAnak[]     = round((float) $item->tinggi_badan, 1);
            $tbMedian[]   = $who['tb_u']['median'];
            $tbStunting[] = $who['tb_u']['sd2_neg'];
            $tbSd2Pos[]   = $who['tb_u']['sd2_pos'];
        }

        return [
            'has_data' => $chronological->isNotEmpty(),
            'labels'   => $labels,
            'bb' => [
                'anak'    => $bbAnak,
                'median'  => $bbMedian,
                'sd2_neg' => $bbSd2Neg,
                'sd2_pos' => $bbSd2Pos,
            ],
            'tb' => [
                'anak'     => $tbAnak,
                'median'   => $tbMedian,
                'stunting' => $tbStunting,
                'sd2_pos'  => $tbSd2Pos,
            ],
        ];
    }
}
