<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\InformasiNutrisi;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RekomendasiMpasiAnakService
{
    /**
     * Ambil daftar anak milik pengguna beserta riwayat tumbuh kembang terbaru,
     * tentukan fase usia & status gizi terbaru, lalu cocokkan dengan tabel informasi_nutrisis.
     */
    public function getRekomendasiUntukAnak(
        User $user,
        ?int $anakId = null,
        ?string $filterKondisi = null,
        ?string $searchTerm = null
    ): array {
        $anaks = Anak::with([
            'riwayatTumbuhKembang' => function ($q) {
                $q->orderByDesc('tanggal_pemeriksaan')->orderByDesc('id');
            },
        ])
            ->where('user_id', $user->id)
            ->orderByDesc('tanggal_lahir')
            ->get();

        if ($anaks->isEmpty()) {
            return [
                'has_anak' => false,
                'daftar_anak' => collect(),
                'anak' => null,
                'riwayat_terbaru' => null,
                'profil_usia' => null,
                'profil_status_gizi' => null,
                'rekomendasis' => collect(),
                'filter_kondisi' => $filterKondisi,
                'search_term' => $searchTerm,
            ];
        }

        /** @var Anak $selectedAnak */
        $selectedAnak = $anakId
            ? ($anaks->firstWhere('id', $anakId) ?? $anaks->first())
            : $anaks->first();

        /** @var RiwayatTumbuhKembang|null $riwayatTerbaru */
        $riwayatTerbaru = $selectedAnak->riwayatTumbuhKembang->first();

        $profilUsia = $this->tentukanFaseUsia($selectedAnak);
        $profilStatusGizi = $this->analisisStatusGiziTerbaru($selectedAnak, $riwayatTerbaru);

        $rekomendasis = $this->cocokkanInformasiNutrisi(
            $profilUsia,
            $profilStatusGizi,
            $filterKondisi,
            $searchTerm
        );

        return [
            'has_anak' => true,
            'daftar_anak' => $anaks,
            'anak' => $selectedAnak,
            'riwayat_terbaru' => $riwayatTerbaru,
            'profil_usia' => $profilUsia,
            'profil_status_gizi' => $profilStatusGizi,
            'rekomendasis' => $rekomendasis,
            'filter_kondisi' => $filterKondisi,
            'search_term' => $searchTerm,
        ];
    }

    /**
     * Tentukan kelompok usia MPASI, tekstur, frekuensi, porsi, dan kategori fase nutrisi berdasarkan umur anak.
     */
    public function tentukanFaseUsia(Anak $anak): array
    {
        $usiaBulan = (int) $anak->usia_bulan;
        $usiaFormatted = $anak->usia_formatted;

        if ($usiaBulan < 6) {
            return [
                'kode' => 'asi_eksklusif',
                'usia_bulan' => $usiaBulan,
                'usia_formatted' => $usiaFormatted,
                'kategori_usia' => $anak->kategori_usia,
                'label_fase' => 'Usia 0–5 Bulan • ASI Eksklusif',
                'kategori_fase_db' => 'Ibu Menyusui',
                'tekstur' => '100% ASI Eksklusif (belum diberikan makanan/minuman padat hingga genap 6 bulan)',
                'frekuensi_porsi' => '8–12 kali menyusu per hari (on-demand)',
                'kebutuhan_energi' => 'Dipenuhi penuh dari ASI Ibu (+500 kkal/hari untuk Ibu Menyusui)',
                'panduan_usia' => 'Fokuskan nutrisi pada ibu menyusui agar produksi dan kualitas hindmilk ASI optimal, serta persiapkan jadwal MPASI menjelang usia 6 bulan.',
                'keywords' => ['asi', 'katuk', 'kelor', 'almond', 'menyusui', 'hindmilk', 'sup ayam'],
            ];
        }

        if ($usiaBulan <= 8) {
            return [
                'kode' => 'mpasi_awal',
                'usia_bulan' => $usiaBulan,
                'usia_formatted' => $usiaFormatted,
                'kategori_usia' => $anak->kategori_usia,
                'label_fase' => 'Usia 6–8 Bulan • MPASI Awal (Lumat)',
                'kategori_fase_db' => 'Tumbuh Kembang Anak',
                'tekstur' => 'Bubur kental / lumat halus (disaring, tidak cair)',
                'frekuensi_porsi' => '2–3x makan utama + 1–2x selingan • 2–3 sdm bertahap hingga ½ mangkok (125 ml)',
                'kebutuhan_energi' => '±200 kkal/hari dari MPASI + ASI',
                'panduan_usia' => 'Mulai MPASI menu lengkap sejak hari pertama: karbohidrat, protein hewani (hati ayam, telur, ikan), lemak tambahan (minyak/santan), dan sedikit sayur.',
                'keywords' => ['6 bulan', 'lumat', 'halus', 'bubur', 'hati ayam', 'telur puyuh', 'mpasi'],
            ];
        }

        if ($usiaBulan <= 11) {
            return [
                'kode' => 'mpasi_lanjut',
                'usia_bulan' => $usiaBulan,
                'usia_formatted' => $usiaFormatted,
                'kategori_usia' => $anak->kategori_usia,
                'label_fase' => 'Usia 9–11 Bulan • MPASI Lanjut (Cincang)',
                'kategori_fase_db' => 'Tumbuh Kembang Anak',
                'tekstur' => 'Cincang halus / tim lembek & finger food',
                'frekuensi_porsi' => '3–4x makan utama + 1–2x selingan • ½ mangkok (125 ml)',
                'kebutuhan_energi' => '±300 kkal/hari dari MPASI + ASI',
                'panduan_usia' => 'Tingkatkan tekstur secara bertahap agar bayi berlatih mengunyah, dengan prioritas lauk hewani kaya DHA, zat besi, dan zinc.',
                'keywords' => ['9-24', 'cincang', 'finger food', 'tim', 'salmon', 'bola daging', 'mpasi'],
            ];
        }

        if ($usiaBulan <= 23) {
            return [
                'kode' => 'baduta',
                'usia_bulan' => $usiaBulan,
                'usia_formatted' => $usiaFormatted,
                'kategori_usia' => $anak->kategori_usia,
                'label_fase' => 'Usia 12–23 Bulan • Baduta (Makanan Keluarga)',
                'kategori_fase_db' => 'Tumbuh Kembang Anak',
                'tekstur' => 'Makanan keluarga diiris kecil & lunak, bumbu ringan tidak pedas',
                'frekuensi_porsi' => '3–4x makan utama + 1–2x selingan • ¾–1 mangkok (175–250 ml)',
                'kebutuhan_energi' => '±550 kkal/hari dari makanan + ASI/susu',
                'panduan_usia' => 'Anak berada di fase akhir 1000 HPK; sajikan minimal 2 sumber protein hewani berbeda tiap hari dan hindari jajanan manis sebelum makan.',
                'keywords' => ['12-24', 'keluarga', 'finger food', 'perkedel', 'bola daging', 'telur', 'stunting'],
            ];
        }

        if ($usiaBulan <= 59) {
            return [
                'kode' => 'balita',
                'usia_bulan' => $usiaBulan,
                'usia_formatted' => $usiaFormatted,
                'kategori_usia' => $anak->kategori_usia,
                'label_fase' => 'Usia 2–5 Tahun • Balita Aktif',
                'kategori_fase_db' => 'Tumbuh Kembang Anak',
                'tekstur' => 'Makanan keluarga padat gizi sesuai porsi Isi Piringku Balita',
                'frekuensi_porsi' => '3x makan utama + 2x selingan bergizi',
                'kebutuhan_energi' => '1.125 – 1.400 kkal/hari',
                'panduan_usia' => 'Prioritaskan sarapan tinggi protein dan kolin, variasi sayur buah kaya serat, serta asupan kalsium untuk pertumbuhan tulang optimal.',
                'keywords' => ['balita', 'puding', 'telur', 'kalsium', 'serat', 'protein', 'stunting'],
            ];
        }

        return [
            'kode' => 'anak_sekolah',
            'usia_bulan' => $usiaBulan,
            'usia_formatted' => $usiaFormatted,
            'kategori_usia' => $anak->kategori_usia,
            'label_fase' => 'Usia ≥ 5 Tahun • Anak Pra-Sekolah / Sekolah',
            'kategori_fase_db' => 'Tumbuh Kembang Anak',
            'tekstur' => 'Makanan keluarga lengkap bergizi seimbang',
            'frekuensi_porsi' => '3x makan utama + 1–2x bekal sehat',
            'kebutuhan_energi' => '1.400 – 1.800 kkal/hari',
            'panduan_usia' => 'Pastikan sarapan seimbang kaya protein, zat besi, kalsium, dan serat untuk mendukung konsentrasi belajar dan pertumbuhan.',
            'keywords' => ['protein', 'kalsium', 'serat', 'telur', 'daging', 'salmon'],
        ];
    }

    /**
     * Evaluasi status gizi terbaru anak dari catatan RiwayatTumbuhKembang terbaru
     * atau atribut status_gizi anak bila belum ada pengukuran antropometri.
     */
    public function analisisStatusGiziTerbaru(Anak $anak, ?RiwayatTumbuhKembang $riwayat): array
    {
        if ($riwayat) {
            $rawStatus = strtolower(trim(implode(' ', array_filter([
                $riwayat->status_pertumbuhan,
                $riwayat->z_score_bb_u,
                $riwayat->z_score_tb_u,
                $riwayat->z_score_bb_tb,
            ]))));
            $statusLabel = $riwayat->status_pertumbuhan ?: ($anak->status_gizi ?: 'Normal');
            $statusType = $riwayat->status_type ?: 'normal';
            $tanggalUkur = $riwayat->tanggal_pemeriksaan
                ? Carbon::parse($riwayat->tanggal_pemeriksaan)->locale('id')->translatedFormat('d F Y')
                : '-';
            $sumber = "Pengukuran Antropometri Terbaru ({$tanggalUkur})";
        } else {
            $rawStatus = strtolower(trim((string) ($anak->status_gizi ?? '')));
            $statusLabel = $anak->status_gizi ?: 'Belum Ada Pengukuran Terbaru';
            $statusType = 'normal';
            $tanggalUkur = null;
            $sumber = 'Profil Data Anak (Belum ada riwayat pengukuran antropometri)';
        }

        $isStunting = str_contains($rawStatus, 'stunting') || str_contains($rawStatus, 'pendek');
        $isGiziKurang = str_contains($rawStatus, 'gizi buruk')
            || str_contains($rawStatus, 'gizi kurang')
            || str_contains($rawStatus, 'wasting')
            || str_contains($rawStatus, 'berat badan kurang')
            || str_contains($rawStatus, 'pantauan berat')
            || str_contains($rawStatus, 'faltering')
            || in_array($statusType, ['danger', 'warning'], true);
        $isGiziLebih = str_contains($rawStatus, 'gizi lebih')
            || str_contains($rawStatus, 'obesitas')
            || str_contains($rawStatus, 'overweight');

        if ($isStunting && $isGiziKurang) {
            return [
                'kode' => 'stunting_dan_gizi_kurang',
                'label' => $statusLabel,
                'kategori_ringkas' => 'Perlu Intervensi Kejar Tumbuh (Gizi Kurang & Stunting)',
                'prioritas' => 'tinggi',
                'badge_class' => 'bg-rose-100 text-rose-800 border border-rose-200',
                'sumber' => $sumber,
                'tanggal_ukur' => $tanggalUkur,
                'has_riwayat' => $riwayat !== null,
                'fokus_gizi' => 'Kepadatan Energi Tinggi, Protein Hewani Ganda (Telur, Hati Ayam, Ikan, Daging), Zinc & Zat Besi',
                'anjuran_status' => 'Berikan makanan padat energi berprotein hewani tinggi di setiap makan utama, tambahkan lemak sehat (minyak/santan), dan jadwalkan pemantauan tiap 2 minggu ke Posyandu/Puskesmas.',
                'kondisi_prioritas' => ['Pencegahan Stunting', 'Makanan Bergizi'],
                'keywords' => ['stunting', 'protein hewani', 'hati ayam', 'telur puyuh', 'daging', 'kalori', 'zat besi', 'zinc', 'weight faltering'],
            ];
        }

        if ($isStunting) {
            return [
                'kode' => 'stunting',
                'label' => $statusLabel,
                'kategori_ringkas' => 'Risiko Stunting / Perlu Kejar Tinggi Badan',
                'prioritas' => 'tinggi',
                'badge_class' => 'bg-rose-100 text-rose-800 border border-rose-200',
                'sumber' => $sumber,
                'tanggal_ukur' => $tanggalUkur,
                'has_riwayat' => $riwayat !== null,
                'fokus_gizi' => 'Protein Hewani Lengkap (Asam Amino Esensial), Kalsium, Zinc, Vitamin A & Zat Besi',
                'anjuran_status' => 'Prioritaskan protein hewani setiap kali makan (telur, ikan, hati ayam, daging sapi) serta pangan kaya kalsium dan zinc untuk mendukung pertumbuhan linier anak.',
                'kondisi_prioritas' => ['Pencegahan Stunting', 'Makanan Bergizi'],
                'keywords' => ['stunting', 'protein hewani', 'hati ayam', 'telur', 'salmon', 'zinc', 'kalsium', 'zat besi'],
            ];
        }

        if ($isGiziKurang) {
            return [
                'kode' => 'gizi_kurang',
                'label' => $statusLabel,
                'kategori_ringkas' => 'Gizi Kurang / Kejar Berat Badan (Weight Catch-Up)',
                'prioritas' => 'tinggi',
                'badge_class' => 'bg-amber-100 text-amber-800 border border-amber-200',
                'sumber' => $sumber,
                'tanggal_ukur' => $tanggalUkur,
                'has_riwayat' => $riwayat !== null,
                'fokus_gizi' => 'Makanan Padat Energi & Kalori Tinggi, Lemak Tambahan, Protein Hewani & Finger Food Bergizi',
                'anjuran_status' => 'Tingkatkan kepadatan kalori per suapan dengan menambahkan minyak kelapa/mentega/santan dan lauk hewani berlemak sehat; berikan porsi kecil namun lebih sering.',
                'kondisi_prioritas' => ['Pencegahan Stunting', 'Makanan Bergizi'],
                'keywords' => ['kalori', 'energi', 'lemak', 'weight faltering', 'perkedel', 'daging', 'telur', 'hati ayam', 'picky eater'],
            ];
        }

        if ($isGiziLebih) {
            return [
                'kode' => 'gizi_lebih',
                'label' => $statusLabel,
                'kategori_ringkas' => 'Risiko Gizi Lebih (Seimbangkan Kalori & Serat)',
                'prioritas' => 'sedang',
                'badge_class' => 'bg-sky-100 text-sky-800 border border-sky-200',
                'sumber' => $sumber,
                'tanggal_ukur' => $tanggalUkur,
                'has_riwayat' => $riwayat !== null,
                'fokus_gizi' => 'Serat Tinggi dari Sayur & Buah Segar, Protein Rendah Lemak (Ikan/Tahu), & Batasi Gula Tambahan',
                'anjuran_status' => 'Atur porsi karbohidrat tidak berlebih, perbanyak sayur dan buah tinggi serat sebagai camilan sehat, serta hindari makanan manis/gorengan berlebih.',
                'kondisi_prioritas' => ['Edukasi Gizi', 'Makanan Bergizi'],
                'keywords' => ['serat', 'buah', 'sayur', 'ikan', 'brokoli', 'puding', 'kalium'],
            ];
        }

        return [
            'kode' => 'normal',
            'label' => $statusLabel,
            'kategori_ringkas' => $riwayat ? 'Pertumbuhan Baik & Normal' : 'Panduan Dasar Sesuai Umur',
            'prioritas' => 'normal',
            'badge_class' => 'bg-emerald-100 text-emerald-800 border border-emerald-200',
            'sumber' => $sumber,
            'tanggal_ukur' => $tanggalUkur,
            'has_riwayat' => $riwayat !== null,
            'fokus_gizi' => 'Gizi Seimbang Beragam: Protein Hewani, Omega-3/DHA, Zat Besi, Kalsium & Serat',
            'anjuran_status' => $riwayat
                ? 'Pertahankan pola makan bergizi seimbang beragam (protein hewani, sayur, buah) dan lanjutkan penimbangan rutin tiap bulan.'
                : 'Belum ada catatan pengukuran antropometri terbaru. Gunakan panduan menu sesuai umur ini sambil melakukan penimbangan rutin di Posyandu.',
            'kondisi_prioritas' => [],
            'keywords' => ['protein', 'dha', 'omega-3', 'kalsium', 'serat', 'kolin', 'zat besi'],
        ];
    }

    /**
     * Hubungkan umur & status gizi anak dengan katalog informasi_nutrisis.
     */
    protected function cocokkanInformasiNutrisi(
        array $profilUsia,
        array $profilStatusGizi,
        ?string $filterKondisi = null,
        ?string $searchTerm = null
    ): Collection {
        $kategoriFase = $profilUsia['kategori_fase_db'];

        $query = InformasiNutrisi::where('kategori_fase', $kategoriFase);
        if ($filterKondisi !== null && trim($filterKondisi) !== '') {
            $query->where('kategori_kondisi', trim($filterKondisi));
        }

        $items = $query->orderByDesc('created_at')->orderByDesc('id')->get();

        $scored = $items->map(function (InformasiNutrisi $item) use ($profilUsia, $profilStatusGizi) {
            $haystack = mb_strtolower(implode(' ', [
                $item->nama_bahan_menu,
                $item->kandungan_gizi,
                $item->saran_penggunaan,
                $item->deskripsi_manfaat ?? '',
                $item->kategori_kondisi,
            ]));

            $usiaHits = 0;
            foreach ($profilUsia['keywords'] as $kw) {
                if (str_contains($haystack, mb_strtolower($kw))) {
                    $usiaHits++;
                }
            }

            $statusHits = 0;
            foreach ($profilStatusGizi['keywords'] as $kw) {
                if (str_contains($haystack, mb_strtolower($kw))) {
                    $statusHits++;
                }
            }

            $kondisiBonus = in_array($item->kategori_kondisi, $profilStatusGizi['kondisi_prioritas'], true) ? 3 : 0;
            $totalScore = ($usiaHits * 2) + ($statusHits * 3) + $kondisiBonus;

            $item->setAttribute('skor_kecocokan', $totalScore);
            $item->setAttribute('cocok_usia', $usiaHits > 0);
            $item->setAttribute('cocok_status_gizi', ($statusHits > 0 || $kondisiBonus > 0));

            return $item;
        });

        // Jika status gizi memerlukan intervensi khusus, tampilkan yang paling relevan lebih dulu
        // atau prioritaskan item yang cocok dengan status gizi bila tersedia.
        $isStatusKhusus = $profilStatusGizi['kode'] !== 'normal';
        $matchedStatus = $scored->filter(fn ($item) => $item->cocok_status_gizi)->values();

        $hasil = ($isStatusKhusus && $matchedStatus->isNotEmpty())
            ? $matchedStatus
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
