<?php

namespace App\Services;

use App\Models\InformasiNutrisi;
use App\Models\PemeriksaanKehamilan;
use App\Models\User;
use Illuminate\Support\Collection;

class RekomendasiMakananPemeriksaanService
{
    /**
     * Query hasil pemeriksaan kehamilan terbaru milik ibu hamil (Technical Task 1 & AC #1).
     */
    public function getPemeriksaanTerbaru(User $user): ?PemeriksaanKehamilan
    {
        return PemeriksaanKehamilan::with(['kehamilan', 'nakes'])
            ->where(function ($q) use ($user) {
                $q->where('user_id', $user->id)
                    ->orWhereHas('kehamilan', function ($kh) use ($user) {
                        $kh->where('user_id', $user->id);
                    });
            })
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('jam_periksa')
            ->orderByDesc('id')
            ->first();
    }

    /**
     * Analisis kondisi klinis pemeriksaan terbaru, hubungkan dengan tabel informasi_nutrisis,
     * dan kembalikan rekomendasi makanan terpersonalisasi (Technical Task 2 & 3, AC #1 & #2).
     */
    public function getRekomendasiUntukIbu(User $user, ?string $filterKondisi = null, ?string $searchTerm = null): array
    {
        $pemeriksaan = $this->getPemeriksaanTerbaru($user);

        if (!$pemeriksaan) {
            return [
                'has_pemeriksaan' => false,
                'pemeriksaan' => null,
                'kondisi_terdeteksi' => [],
                'kebutuhan_nutrisi' => [],
                'rekomendasis' => collect(),
                'filter_kondisi' => $filterKondisi,
                'search_term' => $searchTerm,
            ];
        }

        $analisis = $this->analisisKondisiDanKebutuhan($pemeriksaan);
        $rekomendasis = $this->cocokkanInformasiNutrisi(
            $analisis['kondisi_terdeteksi'],
            $filterKondisi,
            $searchTerm
        );

        return [
            'has_pemeriksaan' => true,
            'pemeriksaan' => $pemeriksaan,
            'kondisi_terdeteksi' => $analisis['kondisi_terdeteksi'],
            'kebutuhan_nutrisi' => $analisis['kebutuhan_nutrisi'],
            'ringkasan_klinis' => $analisis['ringkasan_klinis'],
            'rekomendasis' => $rekomendasis,
            'filter_kondisi' => $filterKondisi,
            'search_term' => $searchTerm,
        ];
    }

    /**
     * Logika pencocokan hasil pemeriksaan dengan kebutuhan nutrisi spesifik.
     */
    public function analisisKondisiDanKebutuhan(PemeriksaanKehamilan $pemeriksaan): array
    {
        $kondisi = [];
        $kebutuhan = [];

        $hbRisk = $pemeriksaan->hb_risk;
        $lilaRisk = $pemeriksaan->lila_risk;

        // 1. Cek Kadar Hemoglobin (Hb Rendah / Anemia)
        $isAnemia = ($hbRisk['is_anemia'] ?? false)
            || in_array($pemeriksaan->status_anemia, ['anemia_ringan', 'anemia_sedang', 'anemia_berat'], true);

        if ($isAnemia) {
            $hbValue = $pemeriksaan->hb !== null ? number_format((float) $pemeriksaan->hb, 1) . ' g/dL' : 'Rendah';
            $kondisi[] = [
                'kode' => 'hb_rendah',
                'judul' => 'Hb Rendah (' . ($hbRisk['kategori'] ?? 'Anemia') . ')',
                'nilai' => 'Hb ' . $hbValue,
                'prioritas' => 'tinggi',
                'badge_class' => 'bg-rose-100 text-rose-800 border border-rose-200',
                'kebutuhan_utama' => 'Zat Besi Heme, Vitamin C, Asam Folat & Protein Hewani',
                'anjuran' => $hbRisk['rekomendasi'] ?? 'Perbanyak sumber zat besi heme dan vitamin C, serta minum Tablet Tambah Darah (TTD) rutin.',
                'tips_makan' => 'Kombinasikan lauk kaya zat besi (daging merah, hati ayam, ikan) dengan sumber vitamin C (tomat, jeruk) dan hindari teh/kopi 2 jam sekitar makan.',
                'keywords' => ['zat besi', 'heme', 'hb', 'hemoglobin', 'anemia', 'folat', 'vitamin c', 'daging', 'tomat', 'hati', 'bayam', 'ikan kembung', 'telur'],
            ];
            $kebutuhan[] = 'Zat Besi Heme (pembentuk hemoglobin)';
            $kebutuhan[] = 'Vitamin C (meningkatkan penyerapan zat besi)';
            $kebutuhan[] = 'Asam Folat & Vitamin B12';
        }

        // 2. Cek Lingkar Lengan Atas (LiLA < 23.5 cm / Risiko KEK)
        $hasLilaValue = $pemeriksaan->lila !== null && (float) $pemeriksaan->lila > 0;
        $isKek = ($hasLilaValue && ($lilaRisk['is_kek'] ?? false))
            || in_array($pemeriksaan->status_kek, ['risiko_kek', 'kek_berat'], true);

        if ($isKek) {
            $lilaValue = $pemeriksaan->lila !== null ? number_format((float) $pemeriksaan->lila, 1) . ' cm' : 'Rendah';
            $kondisi[] = [
                'kode' => 'risiko_kek',
                'judul' => 'LiLA Rendah (' . ($lilaRisk['kategori'] ?? 'Risiko KEK') . ')',
                'nilai' => 'LiLA ' . $lilaValue,
                'prioritas' => 'tinggi',
                'badge_class' => 'bg-amber-100 text-amber-800 border border-amber-200',
                'kebutuhan_utama' => 'Kalori Tinggi, Protein Hewani Ganda & Lemak Sehat',
                'anjuran' => $lilaRisk['rekomendasi'] ?? 'Tambahkan porsi protein hewani dan camilan padat energi setiap hari.',
                'tips_makan' => 'Tambahkan 1–2 porsi selingan padat energi (alpukat, susu, yoghurt, telur, ikan/daging) di sela jadwal makan utama.',
                'keywords' => ['protein', 'kalori', 'energi', 'lemak sehat', 'daging', 'telur', 'ikan', 'alpukat', 'susu', 'stunting', 'iugr'],
            ];
            $kebutuhan[] = 'Protein Hewani Tinggi (perbaikan massa otot & janin)';
            $kebutuhan[] = 'Tambahan Kalori & Lemak Sehat';
        }

        // 3. Cek Tekanan Darah (Hipertensi / Pra-Hipertensi / Rendah)
        $sistol = (int) ($pemeriksaan->sistol ?? 0);
        $diastol = (int) ($pemeriksaan->diastol ?? 0);
        $statusTd = $pemeriksaan->status_tekanan_darah;

        if ($statusTd === 'hipertensi' || $statusTd === 'pra_hipertensi' || $sistol >= 120 || $diastol >= 80) {
            $isHipertensiBerat = ($statusTd === 'hipertensi' || $sistol >= 140 || $diastol >= 90);
            $kondisi[] = [
                'kode' => 'tekanan_darah_tinggi',
                'judul' => $isHipertensiBerat ? 'Tekanan Darah Tinggi (Hipertensi)' : 'Tekanan Darah Meningkat (Pra-Hipertensi)',
                'nilai' => ($pemeriksaan->tekanan_darah ?: "{$sistol}/{$diastol}") . ' mmHg',
                'prioritas' => $isHipertensiBerat ? 'tinggi' : 'sedang',
                'badge_class' => 'bg-red-100 text-red-800 border border-red-200',
                'kebutuhan_utama' => 'Kalium, Kalsium, Serat & Olahan Rendah Garam/Tanpa Gorengan',
                'anjuran' => 'Batasi garam/natrium dan makanan berminyak; utamakan makanan kukus atau pepes serta sumber kalium & kalsium untuk mencegah preeklampsia.',
                'tips_makan' => 'Pilih lauk kukus/pepes (ikan mas/kembung kukus, tahu), perbanyak buah tinggi kalium (alpukat) dan kalsium.',
                'keywords' => ['tekanan darah', 'preeklampsia', 'preeklamsia', 'kalium', 'kalsium', 'pepes', 'kukus', 'bebas kolesterol', 'alpukat', 'serat'],
            ];
            $kebutuhan[] = 'Kalium & Kalsium (menjaga kestabilan tekanan darah)';
            $kebutuhan[] = 'Menu Kukus / Rendah Natrium & Bebas Lemak Jenuh';
        } elseif ($statusTd === 'normal_rendah' || ($sistol > 0 && $sistol < 100)) {
            $kondisi[] = [
                'kode' => 'tekanan_darah_rendah',
                'judul' => 'Tekanan Darah Cenderung Rendah',
                'nilai' => ($pemeriksaan->tekanan_darah ?: "{$sistol}/{$diastol}") . ' mmHg',
                'prioritas' => 'sedang',
                'badge_class' => 'bg-sky-100 text-sky-800 border border-sky-200',
                'kebutuhan_utama' => 'Cairan Cukup, Protein, Zat Besi & Vitamin B Kompleks',
                'anjuran' => 'Penuhi hidrasi minimal 8–10 gelas air putih per hari dan makan porsi kecil namun teratur.',
                'tips_makan' => 'Sertakan sumber protein, zat besi, dan cukup cairan setiap waktu makan.',
                'keywords' => ['isi piringku', 'hidrasi', 'protein', 'zat besi', 'susu', 'sup', 'daging'],
            ];
            $kebutuhan[] = 'Hidrasi Optimal & Porsi Teratur Kaya Protein';
        }

        // 4. Cek Penurunan Berat Badan
        if ($pemeriksaan->perubahan_bb !== null && (float) $pemeriksaan->perubahan_bb < 0) {
            $kondisi[] = [
                'kode' => 'penurunan_bb',
                'judul' => 'Penurunan Berat Badan Ibu',
                'nilai' => number_format((float) $pemeriksaan->perubahan_bb, 1) . ' kg',
                'prioritas' => 'sedang',
                'badge_class' => 'bg-amber-50 text-amber-800 border border-amber-200',
                'kebutuhan_utama' => 'Asupan Energi Seimbang & Camilan Sehat Mudah Cerna',
                'anjuran' => 'Evaluasi mual/nafsu makan dan penuhi asupan nutrisi bertahap dengan porsi kecil tapi sering.',
                'tips_makan' => 'Pilih makanan yang nyaman di lambung seperti sup hangat, yoghurt probiotik, telur, atau alpukat.',
                'keywords' => ['isi piringku', 'yoghurt', 'probiotik', 'alpukat', 'telur', 'sup', 'protein'],
            ];
            $kebutuhan[] = 'Energi Bertahap & Nutrisi Mudah Cerna';
        }

        // 5. Jika semua indikator normal, berikan panduan pemeliharaan gizi kehamilan optimal sesuai trimester
        $trimester = (int) ($pemeriksaan->trimester ?: ($pemeriksaan->usia_gestasi_minggu >= 28 ? 3 : ($pemeriksaan->usia_gestasi_minggu >= 14 ? 2 : 1)));
        if (empty($kondisi)) {
            $trimesterKeywords = match ($trimester) {
                1 => ['asam folat', 'folat', 'alpukat', 'susu', 'isi piringku', 'trimester awal'],
                2 => ['zat besi', 'dha', 'omega-3', 'kalsium', 'ikan kembung', 'telur', 'isi piringku'],
                default => ['kalsium', 'serat', 'probiotik', 'pepes', 'daging', 'isi piringku', 'yoghurt'],
            };

            $kondisi[] = [
                'kode' => 'kondisi_normal',
                'judul' => "Kondisi Pemeriksaan Optimal (Trimester {$trimester})",
                'nilai' => 'Semua indikator normal',
                'prioritas' => 'normal',
                'badge_class' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
                'kebutuhan_utama' => 'Gizi Seimbang (Isi Piringku), Protein Hewani, DHA, Kalsium & Asam Folat',
                'anjuran' => 'Hasil pemeriksaan Anda berada pada rentang normal. Pertahankan pola makan beragam sesuai panduan Isi Piringku Kemenkes RI.',
                'tips_makan' => 'Konsumsi lauk hewani setiap makan utama, sayur dan buah beragam warna, serta cukup air putih.',
                'keywords' => $trimesterKeywords,
            ];
            $kebutuhan[] = 'Protein Hewani & Asam Lemak DHA/Omega-3';
            $kebutuhan[] = 'Asam Folat, Kalsium & Zat Besi Profilaksis';
            $kebutuhan[] = 'Proporsi Seimbang Isi Piringku';
        }

        return [
            'kondisi_terdeteksi' => $kondisi,
            'kebutuhan_nutrisi' => array_values(array_unique($kebutuhan)),
            'ringkasan_klinis' => [
                'trimester' => $trimester,
                'usia_gestasi_minggu' => $pemeriksaan->usia_gestasi_minggu,
                'status_risiko_utama' => count($kondisi) === 1 && $kondisi[0]['kode'] === 'kondisi_normal' ? 'Normal' : 'Perlu Penyesuaian Gizi',
            ],
        ];
    }

    /**
     * Hubungkan kondisi klinis hasil pemeriksaan dengan katalog informasi_nutrisis yang dikelola admin.
     */
    protected function cocokkanInformasiNutrisi(array $kondisiTerdeteksi, ?string $filterKondisi = null, ?string $searchTerm = null): Collection
    {
        $semuaMenuHamil = InformasiNutrisi::where('kategori_fase', 'Masa Kehamilan')
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        // Filter opsional hanya untuk satu kondisi terdeteksi tertentu
        $kondisiAktif = $kondisiTerdeteksi;
        if ($filterKondisi) {
            $filtered = array_values(array_filter($kondisiTerdeteksi, fn ($k) => $k['kode'] === $filterKondisi));
            if (!empty($filtered)) {
                $kondisiAktif = $filtered;
            }
        }

        $isHanyaNormal = count($kondisiAktif) === 1 && $kondisiAktif[0]['kode'] === 'kondisi_normal';

        $scored = $semuaMenuHamil->map(function (InformasiNutrisi $item) use ($kondisiAktif) {
            $haystack = mb_strtolower(implode(' ', [
                $item->nama_bahan_menu,
                $item->kandungan_gizi,
                $item->saran_penggunaan,
                $item->deskripsi_manfaat ?? '',
                $item->kategori_kondisi,
            ]));

            $matchedLabels = [];
            $matchedKeywords = [];
            $totalScore = 0;

            foreach ($kondisiAktif as $kondisi) {
                $hitCount = 0;
                foreach ($kondisi['keywords'] as $kw) {
                    if (str_contains($haystack, mb_strtolower($kw))) {
                        $hitCount++;
                        $matchedKeywords[] = $kw;
                    }
                }

                if ($hitCount > 0) {
                    $matchedLabels[] = [
                        'kode' => $kondisi['kode'],
                        'label' => $kondisi['judul'],
                        'badge_class' => $kondisi['badge_class'],
                    ];
                    $weight = $kondisi['prioritas'] === 'tinggi' ? 3 : ($kondisi['prioritas'] === 'sedang' ? 2 : 1);
                    $totalScore += ($hitCount * $weight);
                }
            }

            $item->setAttribute('skor_kecocokan', $totalScore);
            $item->setAttribute('kondisi_cocok', $matchedLabels);
            $item->setAttribute('kata_kunci_cocok', array_values(array_unique($matchedKeywords)));

            return $item;
        });

        // Untuk kondisi risiko khusus (mis. Hb rendah / KEK / hipertensi), prioritaskan hanya menu yang cocok dengan kebutuhan nutrisinya.
        // Jika hasil filter kosong atau kondisi normal, tampilkan daftar menu Masa Kehamilan terurut skor relevansi.
        $matchedOnly = $scored->filter(fn ($item) => $item->skor_kecocokan > 0)->values();
        $hasil = (!$isHanyaNormal && $matchedOnly->isNotEmpty())
            ? $matchedOnly
            : $scored;

        $hasil = $hasil->sortByDesc('skor_kecocokan')->values();

        if ($searchTerm !== null && trim($searchTerm) !== '') {
            $needle = mb_strtolower(trim($searchTerm));
            $hasil = $hasil->filter(function (InformasiNutrisi $item) use ($needle) {
                $text = mb_strtolower(
                    $item->nama_bahan_menu . ' ' .
                    $item->kandungan_gizi . ' ' .
                    $item->saran_penggunaan . ' ' .
                    ($item->deskripsi_manfaat ?? '') . ' ' .
                    $item->kategori_kondisi
                );
                return str_contains($text, $needle);
            })->values();
        }

        return $hasil;
    }
}
