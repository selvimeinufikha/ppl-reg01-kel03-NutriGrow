<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * PBI-046: Lihat Kategori Risiko Stunting Anak
 *
 * Menghitung indikator pertumbuhan dan menentukan kategori risiko stunting anak berdasarkan:
 * 1. Tinggi badan menurut umur (TB/U)
 * 2. Berat badan menurut umur (BB/U)
 * 3. Berat lahir & panjang lahir
 * 4. Kondisi ibu saat hamil (KEK/LiLA, Anemia/Hb, Hipertensi, TB Ibu, Faktor Risiko)
 *
 * Jika data pengukuran pertumbuhan belum ada, mengembalikan status agar data dilengkapi lebih dulu.
 */
class StuntingRiskCalculator
{
    public const KATEGORI_BELUM_LENGKAP = 'belum_lengkap';
    public const KATEGORI_RISIKO_RENDAH = 'risiko_rendah';
    public const KATEGORI_WASPADA       = 'waspada';
    public const KATEGORI_RISIKO_TINGGI = 'risiko_tinggi';

    /**
     * Evaluasi lengkap kategori risiko stunting untuk satu anak.
     */
    public static function evaluasiRisiko(Anak $anak, ?Collection $riwayatCollection = null): array
    {
        $riwayats = $riwayatCollection ?? $anak->riwayatTumbuhKembang()
            ->orderBy('tanggal_pemeriksaan', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        // Filter pengukuran yang memiliki data TB & BB valid
        $validMeasurements = $riwayats->filter(function ($item) {
            return (float) $item->tinggi_badan > 0 && (float) $item->berat_badan > 0;
        })->values();

        $birthIndicator = self::evaluasiKelahiran($anak);
        $maternalIndicator = self::evaluasiKondisiIbuHamil($anak->kehamilan);

        // Acceptance Criterion: Jika data pengukuran belum ada, tampil pesan agar data dilengkapi lebih dulu.
        if ($validMeasurements->isEmpty()) {
            return [
                'has_measurements'    => false,
                'total_pengukuran'    => 0,
                'kategori_key'        => self::KATEGORI_BELUM_LENGKAP,
                'kategori_label'      => 'Data Belum Cukup',
                'status_pemantauan'   => 'Belum Terpantau',
                'judul_ringkasan'     => 'Data Pengukuran Belum Tersedia',
                'deskripsi_ringkasan' => 'Data pengukuran tinggi badan dan berat badan anak belum tersedia. Silakan lengkapi data pengukuran pertumbuhan anak lebih dulu agar sistem dapat menghitung kategori risiko stunting secara akurat.',
                'pesan_kelengkapan'   => 'Lengkapi data pengukuran antropometri anak (tinggi/panjang badan dan berat badan) terlebih dahulu di Posyandu/Puskesmas atau menu Tumbuh Kembang Anak.',
                'badge_class'         => 'bg-slate-100 text-slate-700 border-slate-300',
                'alert_theme'         => 'slate',
                'skor_risiko'         => 0,
                'faktor_risiko_aktif' => self::kumpulkanFaktorRisikoAwal($birthIndicator, $maternalIndicator),
                'pengukuran_terbaru'  => null,
                'indikator' => [
                    'tb_u'        => self::indikatorKosong('Tinggi Badan menurut Umur (TB/U)', 'Belum ada pengukuran tinggi/panjang badan.'),
                    'bb_u'        => self::indikatorKosong('Berat Badan menurut Umur (BB/U)', 'Belum ada pengukuran berat badan.'),
                    'kelahiran'   => $birthIndicator,
                    'kondisi_ibu' => $maternalIndicator,
                ],
                'kbm_info'            => null,
            ];
        }

        /** @var RiwayatTumbuhKembang $latest */
        $latest = $validMeasurements->first();
        /** @var RiwayatTumbuhKembang|null $previous */
        $previous = $validMeasurements->get(1);

        $tglLahir = $anak->tanggal_lahir ? $anak->tanggal_lahir->format('Y-m-d') : Carbon::now()->subMonths((int) $latest->usia_bulan)->format('Y-m-d');
        $tglUkur  = $latest->tanggal_pemeriksaan ? $latest->tanggal_pemeriksaan->format('Y-m-d') : Carbon::now()->format('Y-m-d');

        $umurSaatUkur = StatusGiziCalculator::hitungUmur($tglLahir, $tglUkur);
        $usiaBulan    = $umurSaatUkur['bulan'];

        $gizi = StatusGiziCalculator::hitungStatusGizi(
            $usiaBulan,
            (float) $latest->berat_badan,
            (float) $latest->tinggi_badan,
            $anak->jenis_kelamin ?? 'Perempuan'
        );

        $zTBU = $gizi['z_score_tb_u_nilai'];
        $zBBU = $gizi['z_score_bb_u_nilai'];

        // Hitung Kenaikan Berat Badan Minimal (KBM) bila ada >= 2 pengukuran
        $kbmInfo = self::hitungKbm($latest, $previous, $usiaBulan);

        // 1. Indikator TB/U
        $tbIndicator = self::evaluasiTBU($zTBU, $gizi);

        // 2. Indikator BB/U
        $bbIndicator = self::evaluasiBBU($zBBU, $gizi, $kbmInfo);

        // 3. Gabungkan skor risiko dari 4 komponen
        $totalSkor = $tbIndicator['skor']
            + $bbIndicator['skor']
            + $birthIndicator['skor']
            + $maternalIndicator['skor'];

        $faktorRisikoAktif = array_values(array_merge(
            $tbIndicator['catatan_risiko'],
            $bbIndicator['catatan_risiko'],
            $birthIndicator['catatan_risiko'],
            $maternalIndicator['catatan_risiko']
        ));

        // Penentuan Kategori Risiko Stunting
        $kategori = self::tentukanKategoriRisiko($zTBU, $zBBU, $totalSkor, $kbmInfo, $faktorRisikoAktif);

        Carbon::setLocale('id');
        $tglFormatted = $latest->tanggal_pemeriksaan
            ? Carbon::parse($latest->tanggal_pemeriksaan)->translatedFormat('d F Y')
            : '-';

        return [
            'has_measurements'    => true,
            'total_pengukuran'    => $validMeasurements->count(),
            'kategori_key'        => $kategori['key'],
            'kategori_label'      => $kategori['label'],
            'status_pemantauan'   => $validMeasurements->count() >= 3 ? 'Rutin Terpantau' : 'Mulai Terpantau',
            'judul_ringkasan'     => $kategori['judul'],
            'deskripsi_ringkasan' => $kategori['deskripsi'],
            'pesan_kelengkapan'   => null,
            'badge_class'         => $kategori['badge_class'],
            'alert_theme'         => $kategori['theme'],
            'skor_risiko'         => $totalSkor,
            'faktor_risiko_aktif' => $faktorRisikoAktif,
            'pengukuran_terbaru'  => [
                'id'         => $latest->id,
                'tanggal'    => $tglFormatted,
                'raw_date'   => $tglUkur,
                'usia_bulan' => $usiaBulan,
                'usia_label' => $umurSaatUkur['label'],
                'bb'         => (float) $latest->berat_badan,
                'tb'         => (float) $latest->tinggi_badan,
                'faskes'     => $latest->faskes_pemeriksa ?: 'Posyandu / Puskesmas',
                'nakes'      => $latest->nama_nakes ?: 'Tenaga Kesehatan',
            ],
            'indikator' => [
                'tb_u'        => $tbIndicator,
                'bb_u'        => $bbIndicator,
                'kelahiran'   => $birthIndicator,
                'kondisi_ibu' => $maternalIndicator,
            ],
            'kbm_info' => $kbmInfo,
        ];
    }

    /**
     * Evaluasi indikator Tinggi Badan menurut Umur (TB/U).
     */
    private static function evaluasiTBU(float $zTBU, array $gizi): array
    {
        $skor = 0;
        $catatan = [];
        $statusLevel = 'normal';

        if ($zTBU < -3.0) {
            $skor = 4;
            $statusLevel = 'danger';
            $catatan[] = 'Tinggi badan sangat pendek terhadap usia (Z-Score TB/U ' . $gizi['z_score_tb_u'] . ', kategori stunting berat).';
        } elseif ($zTBU < -2.0) {
            $skor = 3;
            $statusLevel = 'danger';
            $catatan[] = 'Tinggi badan berada di bawah -2 SD (Z-Score TB/U ' . $gizi['z_score_tb_u'] . ', indikasi stunting/pendek).';
        } elseif ($zTBU < -1.0) {
            $skor = 1;
            $statusLevel = 'warning';
            $catatan[] = 'Tinggi badan berada di zona batas bawah (-2 SD s/d -1 SD, Z-Score TB/U ' . $gizi['z_score_tb_u'] . ').';
        }

        return [
            'nama'           => 'Tinggi Badan menurut Umur (TB/U)',
            'nilai_utama'    => $gizi['z_score_tb_u'],
            'z_score'        => $zTBU,
            'status_label'   => $gizi['status_tb_u'],
            'status_level'   => $statusLevel,
            'skor'           => $skor,
            'catatan_risiko' => $catatan,
            'keterangan'     => $zTBU >= -2.0
                ? 'Tinggi badan masih di atas ambang batas -2 SD (Normal).'
                : 'Tinggi badan di bawah standar -2 SD menurut usia (Permenkes No. 2/2020).',
        ];
    }

    /**
     * Evaluasi indikator Berat Badan menurut Umur (BB/U) & tren KBM.
     */
    private static function evaluasiBBU(float $zBBU, array $gizi, ?array $kbmInfo): array
    {
        $skor = 0;
        $catatan = [];
        $statusLevel = 'normal';

        if ($zBBU < -3.0) {
            $skor = 3;
            $statusLevel = 'danger';
            $catatan[] = 'Berat badan sangat kurang terhadap usia (Z-Score BB/U ' . $gizi['z_score_bb_u'] . ', gizi buruk).';
        } elseif ($zBBU < -2.0) {
            $skor = 2;
            $statusLevel = 'warning';
            $catatan[] = 'Berat badan kurang terhadap usia (Z-Score BB/U ' . $gizi['z_score_bb_u'] . ', gizi kurang).';
        } elseif ($zBBU < -1.0) {
            $skor = 1;
            $statusLevel = 'warning';
            $catatan[] = 'Berat badan berada di zona rentan (-2 SD s/d -1 SD, Z-Score BB/U ' . $gizi['z_score_bb_u'] . ').';
        }

        if ($kbmInfo && !$kbmInfo['memenuhi_kbm']) {
            $skor += 1;
            if ($statusLevel === 'normal') {
                $statusLevel = 'warning';
            }
            $catatan[] = 'Kenaikan berat badan (' . $kbmInfo['kenaikan_gram'] . ' g) berada di bawah standar kenaikan minimal (KBM ' . $kbmInfo['target_kbm_gram'] . ' g).';
        }

        return [
            'nama'           => 'Berat Badan menurut Umur (BB/U)',
            'nilai_utama'    => $gizi['z_score_bb_u'],
            'z_score'        => $zBBU,
            'status_label'   => $gizi['status_bb_u'],
            'status_level'   => $statusLevel,
            'skor'           => $skor,
            'catatan_risiko' => $catatan,
            'keterangan'     => $kbmInfo
                ? ($kbmInfo['memenuhi_kbm']
                    ? "Pertumbuhan berat badan memenuhi KBM (+{$kbmInfo['kenaikan_gram']}g / target {$kbmInfo['target_kbm_gram']}g)."
                    : "Kenaikan melambat: +{$kbmInfo['kenaikan_gram']}g (Target minimal BB: +{$kbmInfo['target_kbm_gram']}g).")
                : $gizi['status_bb_u'],
        ];
    }

    /**
     * Evaluasi riwayat berat lahir dan panjang lahir anak.
     * Standar Kemenkes RI:
     * - Berat lahir < 2.5 kg => BBLR (faktor risiko stunting)
     * - Panjang lahir < 48.0 cm => Panjang lahir pendek (faktor risiko stunting)
     */
    public static function evaluasiKelahiran(Anak $anak): array
    {
        $bbLahir = $anak->berat_lahir !== null ? (float) $anak->berat_lahir : null;
        $pbLahir = $anak->panjang_lahir !== null ? (float) $anak->panjang_lahir : null;

        if ($bbLahir === null && $pbLahir === null) {
            return [
                'nama'           => 'Berat & Panjang Lahir',
                'nilai_utama'    => 'Belum tercatat',
                'status_label'   => 'Data Lahir Belum Diisi',
                'status_level'   => 'muted',
                'skor'           => 0,
                'catatan_risiko' => [],
                'berat_lahir'    => null,
                'panjang_lahir'  => null,
                'keterangan'     => 'Riwayat berat dan panjang lahir belum dicatat pada profil Data Anak.',
            ];
        }

        $skor = 0;
        $catatan = [];
        $statusLevel = 'normal';
        $labelParts = [];

        if ($bbLahir !== null) {
            if ($bbLahir < 2.5) {
                $skor += 2;
                $statusLevel = 'warning';
                $labelParts[] = 'BBLR (' . number_format($bbLahir, 2) . ' kg < 2.5 kg)';
                $catatan[] = 'Riwayat Berat Badan Lahir Rendah (BBLR: ' . number_format($bbLahir, 2) . ' kg < 2.5 kg).';
            } else {
                $labelParts[] = 'BB Lahir Normal (' . number_format($bbLahir, 2) . ' kg)';
            }
        }

        if ($pbLahir !== null) {
            if ($pbLahir < 48.0) {
                $skor += 2;
                $statusLevel = 'warning';
                $labelParts[] = 'Panjang Lahir Pendek (' . number_format($pbLahir, 1) . ' cm < 48 cm)';
                $catatan[] = 'Riwayat Panjang Badan Lahir Pendek (' . number_format($pbLahir, 1) . ' cm < 48 cm).';
            } else {
                $labelParts[] = 'PB Lahir Normal (' . number_format($pbLahir, 1) . ' cm)';
            }
        }

        if ($skor >= 4) {
            $statusLevel = 'danger';
        }

        $nilaiUtama = trim(
            ($bbLahir !== null ? number_format($bbLahir, 2) . ' kg' : '-')
            . ' / '
            . ($pbLahir !== null ? number_format($pbLahir, 1) . ' cm' : '-')
        );

        return [
            'nama'           => 'Berat & Panjang Lahir',
            'nilai_utama'    => $nilaiUtama,
            'status_label'   => $skor > 0 ? 'Ada Faktor Risiko Lahir' : 'Kelahiran Normal',
            'status_level'   => $statusLevel,
            'skor'           => $skor,
            'catatan_risiko' => $catatan,
            'berat_lahir'    => $bbLahir,
            'panjang_lahir'  => $pbLahir,
            'keterangan'     => implode(' • ', $labelParts),
        ];
    }

    /**
     * Evaluasi kondisi ibu saat hamil dari data Kehamilan & PemeriksaanKehamilan (ANC).
     */
    public static function evaluasiKondisiIbuHamil(?Kehamilan $kehamilan): array
    {
        if (!$kehamilan) {
            return [
                'nama'           => 'Kondisi Ibu Saat Hamil',
                'nilai_utama'    => 'Belum tertaut',
                'status_label'   => 'Tidak Ada Data Kehamilan Terkait',
                'status_level'   => 'muted',
                'skor'           => 0,
                'catatan_risiko' => [],
                'keterangan'     => 'Profil anak belum dihubungkan dengan riwayat kehamilan ibu.',
            ];
        }

        $pemeriksaans = $kehamilan->relationLoaded('pemeriksaans')
            ? $kehamilan->pemeriksaans
            : $kehamilan->pemeriksaans()->orderBy('tgl_periksa', 'desc')->get();

        $skor = 0;
        $catatan = [];
        $riskTags = [];
        $statusLevel = 'normal';

        // 1. Cek Tinggi Badan Ibu (< 145 cm = faktor risiko maternal short stature)
        if ($kehamilan->tinggi_badan !== null && (float) $kehamilan->tinggi_badan > 0 && (float) $kehamilan->tinggi_badan < 145.0) {
            $skor += 1;
            $statusLevel = 'warning';
            $riskTags[] = 'TB Ibu < 145 cm (' . number_format((float) $kehamilan->tinggi_badan, 1) . ' cm)';
            $catatan[] = 'Tinggi badan ibu saat hamil kurang dari 145 cm (' . number_format((float) $kehamilan->tinggi_badan, 1) . ' cm).';
        }

        // 2. Cek LiLA pra-hamil (< 23.5 cm = KEK)
        if ($kehamilan->lila_pra_hamil !== null && (float) $kehamilan->lila_pra_hamil > 0 && (float) $kehamilan->lila_pra_hamil < 23.5) {
            $skor += 2;
            $statusLevel = 'warning';
            $riskTags[] = 'KEK Pra-Hamil (LiLA ' . number_format((float) $kehamilan->lila_pra_hamil, 1) . ' cm)';
            $catatan[] = 'Ibu mengalami Kurang Energi Kronis (KEK) pra-hamil dengan LiLA ' . number_format((float) $kehamilan->lila_pra_hamil, 1) . ' cm.';
        }

        // 3. Cek Faktor Risiko atau Status Persalinan pada Kehamilan
        if (!empty($kehamilan->faktor_risiko)) {
            $skor += 1;
            if ($statusLevel === 'normal') {
                $statusLevel = 'warning';
            }
            $riskTags[] = $kehamilan->faktor_risiko;
            $catatan[] = 'Catatan faktor risiko kehamilan ibu: ' . $kehamilan->faktor_risiko . '.';
        }

        if (!empty($kehamilan->status_persalinan) && stripos($kehamilan->status_persalinan, 'prematur') !== false) {
            $skor += 2;
            $statusLevel = 'warning';
            $riskTags[] = 'Persalinan Prematur';
            $catatan[] = 'Riwayat kelahiran prematur (' . $kehamilan->status_persalinan . ').';
        }

        // 4. Cek Riwayat Pemeriksaan Kehamilan (ANC): KEK, Anemia, Hipertensi
        if ($pemeriksaans->isNotEmpty()) {
            $adaKekBerat = $pemeriksaans->contains(fn ($p) => $p->status_kek === 'kek_berat' || ($p->lila !== null && (float) $p->lila < 21.0));
            $adaKekRingan = $pemeriksaans->contains(fn ($p) => $p->status_kek === 'risiko_kek' || ($p->lila !== null && (float) $p->lila > 0 && (float) $p->lila < 23.5));

            $adaAnemiaBerat = $pemeriksaans->contains(fn ($p) => $p->status_anemia === 'anemia_berat' || ($p->hb !== null && (float) $p->hb > 0 && (float) $p->hb < 7.0));
            $adaAnemia = $pemeriksaans->contains(fn ($p) => in_array($p->status_anemia, ['anemia_ringan', 'anemia_sedang', 'anemia_berat']) || ($p->hb !== null && (float) $p->hb > 0 && (float) $p->hb < 11.0));

            $adaHipertensi = $pemeriksaans->contains(fn ($p) => $p->status_tekanan_darah === 'hipertensi' || ($p->sistol !== null && (int) $p->sistol >= 140));

            if ($adaKekBerat) {
                $skor += 2;
                $statusLevel = 'danger';
                $riskTags[] = 'KEK Berat Saat Hamil';
                $catatan[] = 'Terdeteksi riwayat KEK berat pada pemeriksaan kehamilan (LiLA < 21 cm).';
            } elseif ($adaKekRingan && $kehamilan->lila_pra_hamil === null) {
                $skor += 2;
                $statusLevel = 'warning';
                $riskTags[] = 'Risiko KEK (LiLA < 23.5 cm)';
                $catatan[] = 'Terdeteksi risiko KEK selama kehamilan (LiLA < 23.5 cm).';
            }

            if ($adaAnemiaBerat) {
                $skor += 2;
                $statusLevel = 'danger';
                $riskTags[] = 'Anemia Berat Saat Hamil';
                $catatan[] = 'Terdeteksi riwayat anemia berat saat kehamilan (Hb < 7.0 g/dL).';
            } elseif ($adaAnemia) {
                $skor += 1;
                if ($statusLevel === 'normal') {
                    $statusLevel = 'warning';
                }
                $riskTags[] = 'Anemia Kehamilan';
                $catatan[] = 'Terdeteksi riwayat anemia selama masa kehamilan.';
            }

            if ($adaHipertensi) {
                $skor += 1;
                if ($statusLevel === 'normal') {
                    $statusLevel = 'warning';
                }
                $riskTags[] = 'Hipertensi Kehamilan';
                $catatan[] = 'Terdeteksi riwayat hipertensi pada pemeriksaan kehamilan.';
            }
        }

        $riskTags = array_values(array_unique($riskTags));
        $catatan = array_values(array_unique($catatan));

        if ($skor >= 3) {
            $statusLevel = 'danger';
        }

        $nilaiUtama = empty($riskTags)
            ? ($pemeriksaans->isNotEmpty() ? 'Normal (' . $pemeriksaans->count() . ' ANC)' : 'Kehamilan Normal')
            : implode(', ', array_slice($riskTags, 0, 2));

        return [
            'nama'           => 'Kondisi Ibu Saat Hamil',
            'nilai_utama'    => $nilaiUtama,
            'status_label'   => empty($riskTags) ? 'Kondisi Ibu Baik' : 'Ada Faktor Risiko Maternal',
            'status_level'   => $statusLevel,
            'skor'           => $skor,
            'catatan_risiko' => $catatan,
            'jumlah_anc'     => $pemeriksaans->count(),
            'keterangan'     => empty($riskTags)
                ? 'Tidak ditemukan catatan risiko KEK, anemia, atau komplikasi bermakna pada kehamilan terkait.'
                : 'Faktor kondisi ibu saat hamil: ' . implode(' • ', $riskTags),
        ];
    }

    /**
     * Hitung Kenaikan Berat Badan Minimal (KBM) sesuai usia bulan (Permenkes/KMS).
     */
    private static function hitungKbm(RiwayatTumbuhKembang $latest, ?RiwayatTumbuhKembang $previous, int $usiaBulan): ?array
    {
        if (!$previous) {
            return null;
        }

        $selisihGram = (int) round(((float) $latest->berat_badan - (float) $previous->berat_badan) * 1000);

        // Standar KBM KMS Indonesia (gram/bulan):
        // 1 bln: 800g, 2 bln: 900g, 3 bln: 800g, 4 bln: 600g, 5 bln: 500g, 6-11 bln: 300-400g, 12-60 bln: 200g
        $targetKbm = match (true) {
            $usiaBulan <= 1 => 800,
            $usiaBulan === 2 => 900,
            $usiaBulan === 3 => 800,
            $usiaBulan === 4 => 600,
            $usiaBulan <= 6 => 500,
            $usiaBulan <= 11 => 300,
            default => 200,
        };

        // Jika jarak pengukuran lebih dari 1 bulan, sesuaikan minimal proporsional (maks 3 bulan)
        $selisihBulan = 1;
        if ($latest->tanggal_pemeriksaan && $previous->tanggal_pemeriksaan) {
            $diffMonths = (int) round(Carbon::parse($previous->tanggal_pemeriksaan)->diffInMonths(Carbon::parse($latest->tanggal_pemeriksaan)));
            $selisihBulan = max(1, min(3, $diffMonths));
        }

        $targetTotal = $targetKbm * $selisihBulan;

        return [
            'kenaikan_gram'   => $selisihGram,
            'target_kbm_gram' => $targetTotal,
            'memenuhi_kbm'    => $selisihGram >= $targetTotal,
        ];
    }

    /**
     * Tentukan kategori akhir risiko stunting dari Z-score dan gabungan skor 4 komponen.
     */
    private static function tentukanKategoriRisiko(
        float $zTBU,
        float $zBBU,
        int $totalSkor,
        ?array $kbmInfo,
        array $faktorRisikoAktif
    ): array {
        // Kategori 1: RISIKO TINGGI
        if ($zTBU < -2.0 || $zBBU < -3.0 || $totalSkor >= 5) {
            $alasan = !empty($faktorRisikoAktif)
                ? implode(' ', array_slice($faktorRisikoAktif, 0, 3))
                : 'Indikator antropometri menunjukkan risiko tinggi stunting.';

            return [
                'key'         => self::KATEGORI_RISIKO_TINGGI,
                'label'       => 'Risiko Tinggi',
                'judul'       => 'Risiko Tinggi Stunting — Perlu Intervensi & Evaluasi Klinis',
                'deskripsi'   => $alasan . ' Disarankan segera berkonsultasi dengan dokter anak, bidan, atau ahli gizi di Puskesmas untuk tata laksana nutrisi intensif.',
                'badge_class' => 'bg-rose-100 text-rose-800 border-rose-300',
                'theme'       => 'rose',
            ];
        }

        // Kategori 2: WASPADA / RISIKO SEDANG
        $growthFaltering = $kbmInfo && !$kbmInfo['memenuhi_kbm'];
        if ($zBBU < -2.0 || $totalSkor >= 2 || $growthFaltering) {
            $alasan = !empty($faktorRisikoAktif)
                ? implode(' ', array_slice($faktorRisikoAktif, 0, 3))
                : 'Terdapat indikator pertumbuhan atau riwayat faktor risiko yang perlu dipantau lebih ketat.';

            return [
                'key'         => self::KATEGORI_WASPADA,
                'label'       => 'Waspada',
                'judul'       => 'Waspada — Risiko Sedang / Pertumbuhan Perlu Dipantau',
                'deskripsi'   => $alasan . ' Belum merupakan diagnosis stunting definitif — disarankan evaluasi gizi dan pemantauan berkala bersama Bidan di Posyandu atau Puskesmas.',
                'badge_class' => 'bg-amber-100 text-amber-800 border-amber-300',
                'theme'       => 'amber',
            ];
        }

        // Kategori 3: RISIKO RENDAH / NORMAL
        $catatanTambahan = !empty($faktorRisikoAktif)
            ? ' Catatan pemantauan: ' . implode(' ', $faktorRisikoAktif)
            : '';

        return [
            'key'         => self::KATEGORI_RISIKO_RENDAH,
            'label'       => 'Risiko Rendah (Normal)',
            'judul'       => 'Risiko Rendah — Pertumbuhan Optimal & Normal',
            'deskripsi'   => 'Tinggi badan menurut umur (TB/U) dan berat badan menurut umur (BB/U) anak berada pada rentang standar normal WHO.' . $catatanTambahan . ' Pertahankan asupan protein hewani seimbang dan pemantauan rutin di Posyandu.',
            'badge_class' => 'bg-emerald-100 text-emerald-800 border-emerald-300',
            'theme'       => 'emerald',
        ];
    }

    private static function indikatorKosong(string $nama, string $keterangan): array
    {
        return [
            'nama'           => $nama,
            'nilai_utama'    => '-',
            'z_score'        => null,
            'status_label'   => 'Belum Ada Pengukuran',
            'status_level'   => 'muted',
            'skor'           => 0,
            'catatan_risiko' => [],
            'keterangan'     => $keterangan,
        ];
    }

    private static function kumpulkanFaktorRisikoAwal(array $birthIndicator, array $maternalIndicator): array
    {
        return array_values(array_merge(
            $birthIndicator['catatan_risiko'] ?? [],
            $maternalIndicator['catatan_risiko'] ?? []
        ));
    }
}
