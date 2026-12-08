<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use App\Notifications\StuntingRiskAlertNotification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Schema;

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
            $indikatorKosong = [
                'tb_u'        => self::indikatorKosong('Tinggi Badan menurut Umur (TB/U)', 'Belum ada pengukuran tinggi/panjang badan.'),
                'bb_u'        => self::indikatorKosong('Berat Badan menurut Umur (BB/U)', 'Belum ada pengukuran berat badan.'),
                'kelahiran'   => $birthIndicator,
                'kondisi_ibu' => $maternalIndicator,
            ];
            $alasanKosong = self::generateAlasanPenilaian(self::KATEGORI_BELUM_LENGKAP, $indikatorKosong, null, 0);
            $saranKosong  = self::getSaranTindakLanjut(self::KATEGORI_BELUM_LENGKAP, $indikatorKosong, null, $anak->id);

            return [
                'has_measurements'           => false,
                'total_pengukuran'           => 0,
                'kategori_key'               => self::KATEGORI_BELUM_LENGKAP,
                'kategori_label'             => 'Data Belum Cukup',
                'status_pemantauan'          => 'Belum Terpantau',
                'judul_ringkasan'            => 'Data Pengukuran Belum Tersedia',
                'deskripsi_ringkasan'        => 'Data pengukuran tinggi badan dan berat badan anak belum tersedia. Silakan lengkapi data pengukuran pertumbuhan anak lebih dulu agar sistem dapat menghitung kategori risiko stunting secara akurat.',
                'pesan_kelengkapan'          => 'Lengkapi data pengukuran antropometri anak (tinggi/panjang badan dan berat badan) terlebih dahulu di Posyandu/Puskesmas atau menu Tumbuh Kembang Anak.',
                'badge_class'                => 'bg-slate-100 text-slate-700 border-slate-300',
                'alert_theme'                => 'slate',
                'skor_risiko'                => 0,
                'faktor_risiko_aktif'        => self::kumpulkanFaktorRisikoAwal($birthIndicator, $maternalIndicator),
                'pengukuran_terbaru'         => null,
                'indikator'                  => $indikatorKosong,
                'kbm_info'                   => null,
                'alasan_penilaian'           => $alasanKosong,
                'saran_tindak_lanjut'        => $saranKosong,
                'keterangan_peringatan_dini' => self::getKeteranganPeringatanDini(),
                'peringatan'                 => self::evaluasiPeringatanRisiko(self::KATEGORI_BELUM_LENGKAP, $anak),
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

        $indikatorLengkap = [
            'tb_u'        => $tbIndicator,
            'bb_u'        => $bbIndicator,
            'kelahiran'   => $birthIndicator,
            'kondisi_ibu' => $maternalIndicator,
        ];

        $alasanPenilaian   = self::generateAlasanPenilaian($kategori['key'], $indikatorLengkap, $kbmInfo, $totalSkor);
        $saranTindakLanjut = self::getSaranTindakLanjut($kategori['key'], $indikatorLengkap, $kbmInfo, $anak->id);

        return [
            'has_measurements'           => true,
            'total_pengukuran'           => $validMeasurements->count(),
            'kategori_key'               => $kategori['key'],
            'kategori_label'             => $kategori['label'],
            'status_pemantauan'          => $validMeasurements->count() >= 3 ? 'Rutin Terpantau' : 'Mulai Terpantau',
            'judul_ringkasan'            => $kategori['judul'],
            'deskripsi_ringkasan'        => $kategori['deskripsi'],
            'pesan_kelengkapan'          => null,
            'badge_class'                => $kategori['badge_class'],
            'alert_theme'                => $kategori['theme'],
            'skor_risiko'                => $totalSkor,
            'faktor_risiko_aktif'        => $faktorRisikoAktif,
            'pengukuran_terbaru'         => [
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
            'indikator'                  => $indikatorLengkap,
            'kbm_info'                   => $kbmInfo,
            'alasan_penilaian'           => $alasanPenilaian,
            'saran_tindak_lanjut'        => $saranTindakLanjut,
            'keterangan_peringatan_dini' => self::getKeteranganPeringatanDini(),
            'peringatan'                 => self::evaluasiPeringatanRisiko($kategori['key'], $anak),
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

    /**
     * PBI-047: Keterangan wajib bahwa hasil penilaian merupakan peringatan dini, bukan diagnosis medis.
     */
    public static function getKeteranganPeringatanDini(): array
    {
        return [
            'badge' => 'Peringatan Dini • Bukan Diagnosis Medis',
            'judul' => 'Hasil ini merupakan peringatan dini, bukan diagnosis medis.',
            'isi'   => 'Penilaian kategori risiko stunting di NutriGrow dihitung secara otomatis dari data antropometri, riwayat kelahiran, dan kondisi kehamilan sebagai skrining peringatan dini keluarga—bukan merupakan diagnosis medis definitif. Untuk kepastian klinis, konsultasikan langsung dengan dokter anak, bidan, atau ahli gizi di Puskesmas/Posyandu.',
        ];
    }

    /**
     * PBI-047: Hasilkan alasan penilaian risiko yang terstruktur dan mudah dipahami orang tua.
     */
    public static function generateAlasanPenilaian(
        string $kategoriKey,
        array $indikator,
        ?array $kbmInfo,
        int $totalSkor
    ): array {
        $items = [];

        // 1. Alasan dari TB/U
        $tb = $indikator['tb_u'];
        $items[] = [
            'komponen'     => 'Tinggi Badan menurut Umur (TB/U)',
            'nilai'        => $tb['nilai_utama'],
            'status_label' => $tb['status_label'],
            'status_level' => $tb['status_level'],
            'alasan'       => !empty($tb['catatan_risiko'])
                ? implode(' ', $tb['catatan_risiko'])
                : ($tb['z_score'] !== null
                    ? 'Tinggi/panjang badan anak berada pada batas normal (' . $tb['nilai_utama'] . ', di atas ambang -2 SD standar WHO).'
                    : 'Pengukuran tinggi/panjang badan anak belum tercatat.'),
        ];

        // 2. Alasan dari BB/U & KBM
        $bb = $indikator['bb_u'];
        $bbAlasan = !empty($bb['catatan_risiko'])
            ? implode(' ', $bb['catatan_risiko'])
            : ($bb['z_score'] !== null
                ? 'Berat badan anak berada dalam rentang sehat (' . $bb['nilai_utama'] . ') sesuai kurva pertumbuhan WHO.'
                : 'Pengukuran berat badan anak belum tercatat.');
        if ($kbmInfo && $kbmInfo['memenuhi_kbm'] && empty($bb['catatan_risiko'])) {
            $bbAlasan .= ' Kenaikan berat badan (' . $kbmInfo['kenaikan_gram'] . ' g) memenuhi target KBM minimal (' . $kbmInfo['target_kbm_gram'] . ' g).';
        }
        $items[] = [
            'komponen'     => 'Berat Badan menurut Umur (BB/U)',
            'nilai'        => $bb['nilai_utama'],
            'status_label' => $bb['status_label'],
            'status_level' => $bb['status_level'],
            'alasan'       => $bbAlasan,
        ];

        // 3. Alasan dari Berat & Panjang Lahir
        $lahir = $indikator['kelahiran'];
        $items[] = [
            'komponen'     => 'Berat & Panjang Lahir',
            'nilai'        => $lahir['nilai_utama'],
            'status_label' => $lahir['status_label'],
            'status_level' => $lahir['status_level'],
            'alasan'       => !empty($lahir['catatan_risiko'])
                ? implode(' ', $lahir['catatan_risiko'])
                : $lahir['keterangan'],
        ];

        // 4. Alasan dari Kondisi Ibu Saat Hamil
        $ibu = $indikator['kondisi_ibu'];
        $items[] = [
            'komponen'     => 'Kondisi Ibu Saat Hamil',
            'nilai'        => $ibu['nilai_utama'],
            'status_label' => $ibu['status_label'],
            'status_level' => $ibu['status_level'],
            'alasan'       => !empty($ibu['catatan_risiko'])
                ? implode(' ', $ibu['catatan_risiko'])
                : $ibu['keterangan'],
        ];

        // Ringkasan alasan utama penentuan kategori
        $semuaPemicu = [];
        foreach ($indikator as $ind) {
            if (!empty($ind['catatan_risiko'])) {
                foreach ($ind['catatan_risiko'] as $c) {
                    $semuaPemicu[] = $c;
                }
            }
        }

        $ringkasan = match ($kategoriKey) {
            self::KATEGORI_BELUM_LENGKAP => 'Kategori risiko belum dapat ditentukan karena data pengukuran tinggi badan dan berat badan anak belum tersedia di sistem.',
            self::KATEGORI_RISIKO_TINGGI => 'Kategori Risiko Tinggi ditetapkan karena ditemukan indikator utama stunting atau akumulasi faktor risiko bermakna (skor risiko ' . $totalSkor . '): ' . (!empty($semuaPemicu) ? implode(' ', $semuaPemicu) : 'Z-score pertumbuhan di bawah batas normal.'),
            self::KATEGORI_WASPADA       => 'Kategori Waspada (Risiko Sedang) ditetapkan karena terdapat tanda perlambatan pertumbuhan atau faktor risiko penyerta (skor risiko ' . $totalSkor . '): ' . (!empty($semuaPemicu) ? implode(' ', $semuaPemicu) : 'Perlu pemantauan lebih ketat.'),
            default                      => 'Kategori Risiko Rendah ditetapkan karena seluruh indikator antropometri berada dalam rentang normal WHO' . (!empty($semuaPemicu) ? ', namun tetap disertai catatan pemantauan: ' . implode(' ', $semuaPemicu) : ' dan tidak ditemukan faktor risiko aktif.'),
        };

        return [
            'ringkasan'     => $ringkasan,
            'skor_risiko'   => $totalSkor,
            'pemicu_utama'  => $semuaPemicu,
            'rincian'       => $items,
        ];
    }

    /**
     * PBI-047: Siapkan daftar saran tindak lanjut terstruktur berdasarkan kategori risiko & pemicu aktif.
     */
    public static function getSaranTindakLanjut(
        string $kategoriKey,
        array $indikator,
        ?array $kbmInfo,
        int $anakId
    ): array {
        $saran = [];

        if ($kategoriKey === self::KATEGORI_BELUM_LENGKAP) {
            $saran[] = [
                'judul'        => 'Lengkapi Pengukuran Antropometri Pertama Anak',
                'kategori'     => 'Kelengkapan Data',
                'prioritas'    => 'Prioritas Utama',
                'badge_class'  => 'bg-amber-100 text-amber-800 border-amber-200',
                'deskripsi'    => 'Kunjungi Posyandu atau Puskesmas terdekat untuk menimbang berat badan dan mengukur tinggi/panjang badan anak agar skrining risiko stunting dapat dihitung.',
                'langkah'      => [
                    'Catat berat badan (kg) dan tinggi/panjang badan (cm) terkini bersama tenaga kesehatan.',
                    'Pastikan tanggal lahir, berat lahir, dan panjang lahir pada profil Data Anak sudah terisi lengkap.',
                    'Hubungkan profil anak dengan data kehamilan ibu bila tersedia untuk skrining faktor maternal.',
                ],
                'tautan_label' => 'Lengkapi Data Anak',
                'tautan_url'   => route('data-anak.edit', $anakId),
            ];
            return $saran;
        }

        if ($kategoriKey === self::KATEGORI_RISIKO_TINGGI) {
            $saran[] = [
                'judul'        => 'Konsultasi & Evaluasi Klinis Segera ke Puskesmas / Dokter Anak',
                'kategori'     => 'Pemeriksaan Medis',
                'prioritas'    => 'Segera (≤ 1 Minggu)',
                'badge_class'  => 'bg-rose-100 text-rose-800 border-rose-200',
                'deskripsi'    => 'Bawa hasil skrining peringatan dini ini beserta Buku KIA ke dokter spesialis anak, bidan koordinator, atau ahli gizi di Puskesmas untuk evaluasi diagnostik.',
                'langkah'      => [
                    'Verifikasi pengukuran TB/U dan BB/U ulang dengan alat antropometri terkalibrasi.',
                    'Periksa kemungkinan infeksi berulang (diare, ISPA, TBC, atau anemia pada anak).',
                    'Ikuti program Pemberian Makanan Tambahan (PMT) pemulihan dan suplementasi zat gizi mikro sesuai anjuran tenaga kesehatan.',
                ],
                'tautan_label' => 'Cari Layanan Kesehatan',
                'tautan_url'   => route('layanan-kesehatan.index', ['anak_id' => $anakId, 'kategori' => $kategoriKey]),
            ];

            $saran[] = [
                'judul'        => 'Intervensi Nutrisi Tinggi Protein Hewani & Energi Padat Gizi',
                'kategori'     => 'Nutrisi Harian',
                'prioritas'    => 'Setiap Hari',
                'badge_class'  => 'bg-rose-50 text-rose-700 border-rose-200',
                'deskripsi'    => 'Tingkatkan kepadatan protein hewani di setiap porsi makan untuk mengejar ketertinggalan pertumbuhan linear dan berat badan.',
                'langkah'      => [
                    'Berikan minimal 2 sumber protein hewani per hari (telur ayam, ikan kembung, hati ayam/sapi, daging, atau susu).',
                    'Tambahkan sumber lemak sehat (minyak kelapa/zaitun/santan) pada MPASI/menu balita agar kalori tercukupi.',
                    'Terapkan jadwal makan teratur (3x makan utama + 2x selingan padat gizi).',
                ],
                'tautan_label' => 'Lihat Rekomendasi Nutrisi',
                'tautan_url'   => route('informasi-nutrisi.index'),
            ];

            $saran[] = [
                'judul'        => 'Pemantauan Pertumbuhan Intensif Setiap 2 Minggu',
                'kategori'     => 'Pemantauan Rutin',
                'prioritas'    => 'Setiap 2 Minggu',
                'badge_class'  => 'bg-sky-50 text-sky-700 border-sky-200',
                'deskripsi'    => 'Pantau respons kenaikan berat badan dan pertambahan tinggi badan secara berkala setelah intervensi gizi dimulai.',
                'langkah'      => [
                    'Catat ulang berat badan tiap 2 minggu dan tinggi badan tiap bulan di Posyandu/Puskesmas.',
                    'Pantau grafik Z-score pada menu Riwayat Tumbuh Kembang Anak.',
                ],
                'tautan_label' => 'Lihat Riwayat Tumbuh Kembang',
                'tautan_url'   => route('tumbuh-kembang.index', ['anak_id' => $anakId]),
            ];
        } elseif ($kategoriKey === self::KATEGORI_WASPADA) {
            $saran[] = [
                'judul'        => 'Evaluasi Pola Makan & Konsultasi Gizi di Posyandu / Puskesmas',
                'kategori'     => 'Konseling Gizi',
                'prioritas'    => 'Dalam 2 Minggu',
                'badge_class'  => 'bg-amber-100 text-amber-800 border-amber-200',
                'deskripsi'    => 'Diskusikan tren kenaikan berat badan dan faktor risiko yang terdeteksi bersama bidan atau petugas gizi agar pertumbuhan kembali ke jalur normal.',
                'langkah'      => [
                    'Tinjau ulang porsi, frekuensi, dan tekstur makanan sesuai usia anak.',
                    'Pastikan anak mendapat asupan protein hewani harian (telur 1 butir/hari atau ikan/daging).',
                    'Evaluasi riwayat nafsu makan, pola tidur, dan kondisi kesehatan dalam 1 bulan terakhir.',
                ],
                'tautan_label' => 'Lihat Rekomendasi Nutrisi',
                'tautan_url'   => route('informasi-nutrisi.index'),
            ];

            $saran[] = [
                'judul'        => 'Timbang & Ukur Ulang Bulan Depan untuk Memantau Target KBM',
                'kategori'     => 'Pemantauan Berkala',
                'prioritas'    => 'Bulanan',
                'badge_class'  => 'bg-sky-50 text-sky-700 border-sky-200',
                'deskripsi'    => 'Pemantauan rutin bulanan sangat penting untuk memastikan perlambatan pertumbuhan tidak berlanjut menjadi stunting.',
                'langkah'      => [
                    'Jadwalkan kunjungan rutin Posyandu pada bulan berikutnya tanpa terlewat.',
                    'Bandingkan kenaikan berat badan terhadap target KBM KMS.',
                ],
                'tautan_label' => 'Pantau Grafik Pertumbuhan',
                'tautan_url'   => route('tumbuh-kembang.index', ['anak_id' => $anakId]),
            ];
        } else {
            $saran[] = [
                'judul'        => 'Pertahankan Gizi Seimbang & Protein Hewani Harian',
                'kategori'     => 'Pemeliharaan Gizi',
                'prioritas'    => 'Rutin Harian',
                'badge_class'  => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                'deskripsi'    => 'Pertumbuhan anak saat ini berada pada jalur sehat. Teruskan pola asuh makan sesuai pedoman Isi Piringku Kemenkes RI.',
                'langkah'      => [
                    'Kombinasikan karbohidrat, protein hewani (ikan, telur, ayam, daging), protein nabati, serta sayur/buah.',
                    'Lanjutkan pemberian ASI hingga usia 2 tahun (bila usia < 24 bulan) dan jaga hidrasi harian.',
                ],
                'tautan_label' => 'Eksplorasi Menu Nutrisi',
                'tautan_url'   => route('informasi-nutrisi.index'),
            ];

            $saran[] = [
                'judul'        => 'Lanjutkan Kunjungan Posyandu Bulanan & Imunisasi Lengkap',
                'kategori'     => 'Pemantauan Rutin',
                'prioritas'    => 'Bulanan',
                'badge_class'  => 'bg-sky-50 text-sky-700 border-sky-200',
                'deskripsi'    => 'Pemantauan teratur membantu menjaga kurva BB/U dan TB/U tetap optimal serta memastikan imunisasi dan vitamin A lengkap.',
                'langkah'      => [
                    'Datang ke Posyandu setiap bulan untuk penimbangan dan pengukuran panjang/tinggi badan.',
                    'Jaga kebersihan air minum, sanitasi, dan kebiasaan cuci tangan pakai sabun.',
                ],
                'tautan_label' => 'Lihat Riwayat Pertumbuhan',
                'tautan_url'   => route('tumbuh-kembang.index', ['anak_id' => $anakId]),
            ];
        }

        // Saran tambahan spesifik bila ada faktor kelahiran (BBLR / PB pendek)
        if (($indikator['kelahiran']['skor'] ?? 0) > 0) {
            $saran[] = [
                'judul'        => 'Pendampingan Kejar Tumbuh (Catch-Up Growth) Riwayat Lahir',
                'kategori'     => 'Faktor Kelahiran',
                'prioritas'    => 'Perhatian Khusus',
                'badge_class'  => 'bg-purple-50 text-purple-700 border-purple-200',
                'deskripsi'    => 'Anak dengan riwayat BBLR atau panjang lahir pendek membutuhkan pemantauan kejar tumbuh ekstra selama 1000 Hari Pertama Kehidupan.',
                'langkah'      => [
                    'Pastikan ASI eksklusif / MPASI berdensitas energi & protein tinggi terpantau oleh bidan atau dokter anak.',
                    'Perhatikan grafik kenaikan TB/U setiap bulan agar tetap mengejar garis median WHO.',
                ],
                'tautan_label' => 'Cek Profil Kelahiran Anak',
                'tautan_url'   => route('data-anak.edit', $anakId),
            ];
        }

        // Saran tambahan spesifik bila ada faktor kondisi ibu saat hamil (KEK / Anemia / Hipertensi)
        if (($indikator['kondisi_ibu']['skor'] ?? 0) > 0) {
            $saran[] = [
                'judul'        => 'Tindak Lanjut Faktor Riwayat Kehamilan Ibu',
                'kategori'     => 'Faktor Maternal',
                'prioritas'    => 'Perhatian Khusus',
                'badge_class'  => 'bg-pink-50 text-brand-700 border-pink-200',
                'deskripsi'    => 'Riwayat KEK, anemia, atau kondisi medis saat kehamilan memerlukan dukungan nutrisi ibu menyusui serta pemantauan cadangan zat besi anak.',
                'langkah'      => [
                    'Pastikan ibu mendapat asupan gizi seimbang (dan TTD/suplemen bila masih menyusui).',
                    'Diskusikan kebutuhan suplementasi zat besi atau skrining anemia anak bersama tenaga kesehatan.',
                ],
                'tautan_label' => 'Lihat Edukasi Nutrisi Ibu & Anak',
                'tautan_url'   => route('informasi-nutrisi.index'),
            ];
        }

        return $saran;
    }

    /**
     * PBI-048: Logika pemicu peringatan berdasarkan kategori risiko.
     * Peringatan aktif jika kategori adalah risiko sedang (waspada) atau risiko tinggi.
     */
    public static function evaluasiPeringatanRisiko(string $kategoriKey, Anak $anak): array
    {
        $layananUrl = route('layanan-kesehatan.index', [
            'anak_id'  => $anak->id,
            'kategori' => $kategoriKey,
        ]);

        if ($kategoriKey === self::KATEGORI_RISIKO_TINGGI) {
            return [
                'perlu_peringatan'     => true,
                'level'                => 'tinggi',
                'badge'                => 'Peringatan Risiko Tinggi',
                'judul'                => "Peringatan Dini: Risiko Tinggi Stunting Terdeteksi pada {$anak->nama}",
                'pesan'                => "Hasil skrining pertumbuhan {$anak->nama} menunjukkan kategori Risiko Tinggi. Segera konsultasikan ke Puskesmas, dokter anak, atau fasilitas kesehatan terdekat untuk pemeriksaan dan intervensi gizi.",
                'tautan_layanan_label' => 'Cari Layanan Kesehatan Terdekat',
                'tautan_layanan_url'   => $layananUrl,
            ];
        }

        if ($kategoriKey === self::KATEGORI_WASPADA) {
            return [
                'perlu_peringatan'     => true,
                'level'                => 'sedang',
                'badge'                => 'Peringatan Risiko Sedang (Waspada)',
                'judul'                => "Peringatan Dini: Risiko Sedang (Waspada) Terdeteksi pada {$anak->nama}",
                'pesan'                => "Hasil skrining pertumbuhan {$anak->nama} masuk kategori Waspada (Risiko Sedang). Disarankan segera mengunjungi Posyandu atau Puskesmas terdekat untuk evaluasi gizi dan pemantauan lanjutan.",
                'tautan_layanan_label' => 'Cari Layanan Kesehatan Terdekat',
                'tautan_layanan_url'   => $layananUrl,
            ];
        }

        return [
            'perlu_peringatan'     => false,
            'level'                => 'normal',
            'badge'                => 'Tidak Ada Peringatan Risiko',
            'judul'                => null,
            'pesan'                => null,
            'tautan_layanan_label' => 'Lihat Layanan Kesehatan Terdekat',
            'tautan_layanan_url'   => $layananUrl,
        ];
    }

    /**
     * PBI-048: Kirim notifikasi ke akun orang tua saat risiko sedang atau tinggi terdeteksi.
     * Mencegah duplikasi notifikasi belum terbaca untuk anak dan kategori yang sama.
     */
    public static function kirimPeringatanJikaBerisiko(Anak $anak, array $assessment): bool
    {
        $peringatan = $assessment['peringatan'] ?? null;
        if (!$peringatan || empty($peringatan['perlu_peringatan'])) {
            return false;
        }

        $user = $anak->relationLoaded('user') ? $anak->user : $anak->user()->first();
        if (!$user || !Schema::hasTable('notifications')) {
            return false;
        }

        $kategoriKey = $assessment['kategori_key'] ?? '';

        $sudahAda = $user->unreadNotifications()
            ->where('type', StuntingRiskAlertNotification::class)
            ->get()
            ->contains(function ($notif) use ($anak, $kategoriKey) {
                $data = $notif->data ?? [];
                return (int) ($data['anak_id'] ?? 0) === (int) $anak->id
                    && ($data['kategori_key'] ?? '') === $kategoriKey;
            });

        if ($sudahAda) {
            return false;
        }

        $user->notify(new StuntingRiskAlertNotification($anak, $assessment));
        return true;
    }
}
