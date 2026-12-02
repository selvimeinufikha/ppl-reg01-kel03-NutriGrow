<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Services\StatusGiziCalculator;
use App\Services\StuntingRiskCalculator;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RisikoStuntingController extends Controller
{
    /**
     * Tampilkan halaman Lihat Kategori Risiko Stunting Anak (PBI-046).
     *
     * Query mengambil:
     * - Daftar anak milik pengguna aktif
     * - Riwayat pengukuran pertumbuhan (TB, BB, tanggal ukur)
     * - Data kelahiran (berat lahir, panjang lahir)
     * - Kondisi ibu saat hamil (relasi kehamilan & pemeriksaan kehamilan)
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        Carbon::setLocale('id');

        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
        $namaKeluarga   = $user?->name ?: 'Keluarga NutriGrow';
        $faskesInfo     = 'Posyandu Mawar 1 & Puskesmas Sejahtera';

        // 1. Query data anak beserta relasi pengukuran, kehamilan, dan pemeriksaan kehamilan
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

        // Jika pengguna belum memiliki data anak sama sekali
        if ($anaks->isEmpty()) {
            return view('DashboardPengguna.risiko-stunting', [
                'user'              => $user,
                'namaKeluarga'      => $namaKeluarga,
                'tanggalHariIni'    => $tanggalHariIni,
                'faskesInfo'        => $faskesInfo,
                'anaks'             => collect(),
                'selectedAnak'      => null,
                'assessment'        => null,
                'rentang'           => 'semua',
                'grafikPertumbuhan' => null,
            ]);
        }

        // 2. Pilih profil anak (berdasarkan ?anak_id=... atau anak pertama milik user)
        $selectedAnakId = $request->query('anak_id');
        $selectedAnak   = $selectedAnakId
            ? ($anaks->firstWhere('id', (int) $selectedAnakId) ?? $anaks->first())
            : $anaks->first();

        // 3. Hitung indikator pertumbuhan & tentukan kategori risiko stunting
        $riwayats   = $selectedAnak->riwayatTumbuhKembang;
        $assessment = StuntingRiskCalculator::evaluasiRisiko($selectedAnak, $riwayats);

        // 4. Filter rentang grafik pertumbuhan (6 bulan, 1 tahun, semua data)
        $rentang = $request->query('rentang', 'semua');
        if (!in_array($rentang, ['6_bulan', '1_tahun', 'semua'], true)) {
            $rentang = 'semua';
        }

        $grafikPertumbuhan = $this->buildGrafikPertumbuhan($selectedAnak, $riwayats, $rentang);

        return view('DashboardPengguna.risiko-stunting', [
            'user'              => $user,
            'namaKeluarga'      => $namaKeluarga,
            'tanggalHariIni'    => $tanggalHariIni,
            'faskesInfo'        => $faskesInfo,
            'anaks'             => $anaks,
            'selectedAnak'      => $selectedAnak,
            'assessment'        => $assessment,
            'rentang'           => $rentang,
            'grafikPertumbuhan' => $grafikPertumbuhan,
        ]);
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

        // Urutkan dari terlama ke terbaru untuk kurva waktu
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
        $tbStunting  = []; // Garis batas stunting -2 SD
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
