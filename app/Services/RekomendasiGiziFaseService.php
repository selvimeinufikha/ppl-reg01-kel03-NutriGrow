<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\InformasiNutrisi;
use App\Models\Kehamilan;
use App\Models\Pasangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Collection;

class RekomendasiGiziFaseService
{
    public const SUBJEK_LIST = [
        'pasangan_pra_hamil' => [
            'kode' => 'pasangan_pra_hamil',
            'label' => 'Pasangan Pra-Hamil',
            'subjudul' => 'Prakonsepsi & Persiapan Kehamilan',
            'ikon' => '❤️',
            'deskripsi' => 'Saran asupan folat, zat besi, zinc, dan antioksidan sesuai usia pasangan sebelum kehamilan.',
            'lengkapi_label' => 'Lengkapi Data Pasangan',
            'lengkapi_route' => 'pasangan.index',
        ],
        'ibu_hamil' => [
            'kode' => 'ibu_hamil',
            'label' => 'Ibu Hamil',
            'subjudul' => 'Berdasarkan Usia Kehamilan & Trimester',
            'ikon' => '🤰',
            'deskripsi' => 'Rekomendasi nutrisi spesifik untuk Trimester 1, 2, atau 3 berdasarkan tanggal HPHT aktif.',
            'lengkapi_label' => 'Lengkapi Data Kehamilan',
            'lengkapi_route' => 'kehamilan.index',
        ],
        'anak' => [
            'kode' => 'anak',
            'label' => 'Anak',
            'subjudul' => 'ASI Eksklusif, MPASI & Balita',
            'ikon' => '👶',
            'deskripsi' => 'Saran tekstur, porsi, dan menu gizi sesuai usia bulan anak dari tanggal lahir.',
            'lengkapi_label' => 'Lengkapi Data Anak',
            'lengkapi_route' => 'data-anak.index',
        ],
    ];

    /**
     * Ringkasan status kelengkapan semua subjek milik pengguna untuk kartu pilihan subjek.
     */
    public function ringkasanSemuaSubjek(User $user): array
    {
        $summary = [];
        foreach (array_keys(self::SUBJEK_LIST) as $kode) {
            $eval = $this->evaluasiSubjek($user, $kode, null, false);
            $summary[$kode] = array_merge(self::SUBJEK_LIST[$kode], [
                'data_lengkap' => $eval['data_lengkap'],
                'ringkasan_status' => $eval['ringkasan_status'],
                'sub_fase' => $eval['sub_fase'],
                'missing_fields' => $eval['missing_fields'],
            ]);
        }

        return $summary;
    }

    /**
     * Query data fase/usia pengguna, validasi kelengkapan data, tentukan kategori gizi,
     * dan ambil daftar rekomendasi nutrisi yang sesuai dari database.
     */
    public function evaluasiSubjek(User $user, string $subjek, ?int $anakId = null, bool $withRekomendasi = true): array
    {
        if (!array_key_exists($subjek, self::SUBJEK_LIST)) {
            $subjek = 'ibu_hamil';
        }

        return match ($subjek) {
            'pasangan_pra_hamil' => $this->evaluasiPasanganPraHamil($user, $withRekomendasi),
            'ibu_hamil' => $this->evaluasiIbuHamil($user, $withRekomendasi),
            'anak' => $this->evaluasiAnak($user, $anakId, $withRekomendasi),
        };
    }

    /**
     * Subjek 1: Pasangan Pra-Hamil (Prakonsepsi).
     */
    protected function evaluasiPasanganPraHamil(User $user, bool $withRekomendasi): array
    {
        $pasangan = Pasangan::where('user_id', $user->id)->latest('id')->first();
        $missing = [];

        if (!$pasangan) {
            $missing[] = 'Data pasangan belum ditambahkan pada menu Data Pasangan.';
        } else {
            $namaPasangan = trim((string) ($pasangan->nama ?: $pasangan->nama_lengkap));
            if ($namaPasangan === '') {
                $missing[] = 'Nama pasangan wajib dilengkapi.';
            }
            if (!$pasangan->tanggal_lahir) {
                $missing[] = 'Tanggal lahir pasangan wajib diisi agar sistem dapat menghitung kelompok usia.';
            } elseif (Carbon::parse($pasangan->tanggal_lahir)->isFuture()) {
                $missing[] = 'Tanggal lahir pasangan tidak boleh melebihi tanggal hari ini.';
            }
        }

        if (!empty($missing)) {
            return $this->buildIncompleteResult('pasangan_pra_hamil', $missing, route('pasangan.index'));
        }

        $namaPasangan = trim((string) ($pasangan->nama ?: $pasangan->nama_lengkap));
        $usiaPasangan = (int) Carbon::parse($pasangan->tanggal_lahir)->age;
        $usiaIbu = ($user->tanggal_lahir && !Carbon::parse($user->tanggal_lahir)->isFuture())
            ? (int) Carbon::parse($user->tanggal_lahir)->age
            : null;
        $usiaAcuan = $usiaIbu !== null ? max($usiaPasangan, $usiaIbu) : $usiaPasangan;

        if ($usiaAcuan >= 35) {
            $subFase = 'Prakonsepsi Usia ≥ 35 Tahun';
            $fokusNutrisi = 'Penguatan Asam Folat, Antioksidan, Zinc & Omega-3 untuk Kualitas Sel Reproduksi';
            $kebutuhanHarian = [
                'Energi Harian' => '2.100 – 2.250 kkal/hari',
                'Asam Folat' => '600 – 800 mcg/hari',
                'Zat Besi & Zinc' => 'Fe 18 mg & Zinc 11 mg/hari',
                'Protein & Lemak Sehat' => 'Protein 65 g/hari + DHA/Omega-3',
            ];
            $anjuranPraktis = [
                'Konsumsi sumber folat & antioksidan tinggi setiap hari (brokoli, alpukat, buah beri, biji labu).',
                'Pastikan asupan zat besi heme (hati ayam/daging sapi) 1–2 kali seminggu untuk menjaga hemoglobin optimal.',
                'Tambahkan ikan berlemak sehat (salmon/kembung) minimal 2 porsi per minggu.',
            ];
            $keywords = ['antioksidan', 'sel telur', 'omega-3', 'vitamin e', 'zinc', 'folat'];
        } elseif ($usiaAcuan < 20) {
            $subFase = 'Prakonsepsi Usia < 20 Tahun (Pematangan Cadangan Gizi)';
            $fokusNutrisi = 'Pematangan Cadangan Zat Besi, Kalsium & Protein Tinggi';
            $kebutuhanHarian = [
                'Energi Harian' => '2.150 – 2.300 kkal/hari',
                'Asam Folat' => '400 mcg/hari',
                'Kalsium & Vit D' => 'Kalsium 1.200 mg/hari',
                'Zat Besi Heme' => 'Fe 18–22 mg/hari',
            ];
            $anjuranPraktis = [
                'Cukupi kebutuhan kalsium harian lewat susu fortifikasi untuk menjaga kepadatan tulang.',
                'Utamakan protein hewani lengkap (telur, ikan, ayam) pada setiap waktu makan utama.',
                'Hindari diet ketat agar cadangan energi dan mikronutrien siap menopang kehamilan sehat.',
            ];
            $keywords = ['kalsium', 'zat besi', 'protein', 'susu', 'telur'];
        } else {
            $subFase = 'Prakonsepsi Usia Reproduksi Optimal (20–34 Tahun)';
            $fokusNutrisi = 'Keseimbangan Asam Folat, Zat Besi, Zinc & Vitamin B Kompleks';
            $kebutuhanHarian = [
                'Energi Harian' => '2.000 – 2.250 kkal/hari',
                'Asam Folat' => '400 mcg/hari',
                'Zat Besi & Zinc' => 'Fe 18 mg & Zinc 8–11 mg/hari',
                'Kalsium & Vit D3' => 'Kalsium 1.000 mg/hari',
            ];
            $anjuranPraktis = [
                'Mulai konsumsi makanan kaya asam folat minimal 3 bulan sebelum program kehamilan.',
                'Kombinasikan sumber protein hewani dan nabati (telur, ikan, kacang hijau) untuk kesuburan optimal.',
                'Batasi konsumsi kafein dan makanan tinggi gula tambahan.',
            ];
            $keywords = ['folat', 'zat besi', 'telur', 'alpukat', 'susu', 'omega-3'];
        }

        $kategoriFase = 'Persiapan Kehamilan';
        $rekomendasis = $withRekomendasi
            ? $this->queryDanUrutkanNutrisi($kategoriFase, $keywords)
            : collect();

        $ringkasanUsia = "{$namaPasangan} ({$usiaPasangan} tahun)";
        if ($usiaIbu !== null) {
            $ringkasanUsia .= " • Ibu {$usiaIbu} tahun";
        }

        return [
            'subjek' => 'pasangan_pra_hamil',
            'subjek_info' => self::SUBJEK_LIST['pasangan_pra_hamil'],
            'data_lengkap' => true,
            'missing_fields' => [],
            'lengkapi_url' => route('pasangan.index'),
            'ringkasan_status' => $ringkasanUsia,
            'profil_subjek' => [
                'nama' => $namaPasangan,
                'detail_usia' => $ringkasanUsia,
                'status_label' => $pasangan->status_label,
                'usia_tahun' => $usiaPasangan,
            ],
            'kategori_fase' => $kategoriFase,
            'sub_fase' => $subFase,
            'fokus_nutrisi' => $fokusNutrisi,
            'kebutuhan_harian' => $kebutuhanHarian,
            'anjuran_praktis' => $anjuranPraktis,
            'catatan_khusus' => 'Nutrisi prakonsepsi penting bagi calon ibu maupun calon ayah untuk menunjang kesuburan dan mencegah risiko stunting sejak sebelum pembuahan.',
            'rekomendasis' => $rekomendasis,
            'daftar_anak' => collect(),
            'selected_anak_id' => null,
        ];
    }

    /**
     * Subjek 2: Ibu Hamil (berdasarkan HPHT & Trimester kehamilan aktif).
     */
    protected function evaluasiIbuHamil(User $user, bool $withRekomendasi): array
    {
        $kehamilan = Kehamilan::where('user_id', $user->id)
            ->whereIn('status', ['berlangsung', 'aktif'])
            ->latest('id')
            ->first();

        $missing = [];
        if (!$kehamilan) {
            $missing[] = 'Belum ada data kehamilan aktif yang tercatat pada akun Anda.';
        } elseif (!$kehamilan->hpht) {
            $missing[] = 'Tanggal HPHT (Hari Pertama Haid Terakhir) wajib diisi untuk menghitung usia kehamilan dan trimester.';
        }

        if (!empty($missing)) {
            return $this->buildIncompleteResult('ibu_hamil', $missing, route('kehamilan.index'));
        }

        $calc = PregnancyCalculatorService::hitungLengkap($kehamilan->hpht);
        $trimesterNomor = (int) $calc['trimester']['nomor'];
        $minggu = (int) $calc['usia_minggu'];

        if ($trimesterNomor === 1) {
            $subFase = "Trimester 1 • Usia {$calc['usia_kehamilan']}";
            $kebutuhanHarian = [
                'Tambahan Energi' => '+180 kkal/hari',
                'Asam Folat' => '600 mcg/hari',
                'Protein & Vit B6' => 'Protein 70 g/hari + B6 anti-mual',
                'Cairan Harian' => '2.5 – 3 Liter/hari',
            ];
            $keywords = ['trimester awal', 'trimester 1', 'asam folat', 'folat', 'alpukat', 'susu', 'isi piringku'];
        } elseif ($trimesterNomor === 2) {
            $subFase = "Trimester 2 • Usia {$calc['usia_kehamilan']}";
            $kebutuhanHarian = [
                'Tambahan Energi' => '+300 kkal/hari',
                'Zat Besi (Fe)' => '27–30 mg/hari + 1 Tablet TTD',
                'Kalsium' => '1.200 mg/hari',
                'Omega-3 & DHA' => 'Minimal 200–300 mg DHA/hari',
            ];
            $keywords = ['trimester 2', 'zat besi', 'tomat', 'kalsium', 'dha', 'omega-3', 'yoghurt', 'ikan kembung'];
        } else {
            $subFase = "Trimester 3 • Usia {$calc['usia_kehamilan']}";
            $kebutuhanHarian = [
                'Tambahan Energi' => '+300 s.d. +450 kkal/hari',
                'Kalsium & Fosfor' => '1.200 mg/hari (tulang janin)',
                'Serat & Probiotik' => '28–30 g serat/hari',
                'Zat Besi & Vit K' => 'Persiapan persalinan aman',
            ];
            $keywords = ['trimester 3', 'trimester akhir', 'pepes', 'daging', 'serat', 'yoghurt', 'tulang'];
        }

        $catatanKhusus = $calc['trimester']['fokus_kesehatan'];
        if ($kehamilan->lila_pra_hamil !== null && (float) $kehamilan->lila_pra_hamil < 23.5) {
            $catatanKhusus .= ' Perhatian khusus: LILA pra-hamil tercatat ' . $kehamilan->lila_pra_hamil . ' cm (< 23,5 cm), utamakan tambahan PMT padat energi dan protein hewani ganda.';
        }

        $kategoriFase = 'Masa Kehamilan';
        $rekomendasis = $withRekomendasi
            ? $this->queryDanUrutkanNutrisi($kategoriFase, $keywords)
            : collect();

        return [
            'subjek' => 'ibu_hamil',
            'subjek_info' => self::SUBJEK_LIST['ibu_hamil'],
            'data_lengkap' => true,
            'missing_fields' => [],
            'lengkapi_url' => route('kehamilan.index'),
            'ringkasan_status' => $calc['trimester']['nama'] . " ({$minggu} Minggu)",
            'profil_subjek' => [
                'nama' => $user->name,
                'detail_usia' => "{$calc['usia_kehamilan']} • HPL {$calc['hpl_formatted']}",
                'status_label' => $calc['trimester']['label'],
                'minggu' => $minggu,
                'trimester' => $trimesterNomor,
            ],
            'kategori_fase' => $kategoriFase,
            'sub_fase' => $subFase,
            'fokus_nutrisi' => $calc['trimester']['deskripsi'],
            'kebutuhan_harian' => $kebutuhanHarian,
            'anjuran_praktis' => $calc['trimester']['asupan_nutrisi'],
            'catatan_khusus' => $catatanKhusus,
            'rekomendasis' => $rekomendasis,
            'daftar_anak' => collect(),
            'selected_anak_id' => null,
        ];
    }

    /**
     * Subjek 3: Anak (berdasarkan usia dalam bulan dari tanggal lahir anak).
     */
    protected function evaluasiAnak(User $user, ?int $anakId, bool $withRekomendasi): array
    {
        $anaks = Anak::where('user_id', $user->id)
            ->orderBy('tanggal_lahir', 'desc')
            ->get();

        if ($anaks->isEmpty()) {
            return $this->buildIncompleteResult(
                'anak',
                ['Belum ada data anak yang terdaftar. Silakan tambahkan data anak beserta tanggal lahirnya terlebih dahulu.'],
                route('data-anak.index')
            );
        }

        $anak = $anakId ? ($anaks->firstWhere('id', $anakId) ?? $anaks->first()) : $anaks->first();

        $missing = [];
        if (trim((string) $anak->nama) === '') {
            $missing[] = 'Nama anak wajib dilengkapi.';
        }
        if (!$anak->tanggal_lahir) {
            $missing[] = 'Tanggal lahir anak wajib diisi untuk menentukan fase usia dan tekstur makanan yang sesuai.';
        } elseif (Carbon::parse($anak->tanggal_lahir)->isFuture()) {
            $missing[] = 'Tanggal lahir anak tidak valid (melebihi tanggal hari ini).';
        }

        if (!empty($missing)) {
            return $this->buildIncompleteResult('anak', $missing, route('data-anak.index'));
        }

        $usiaBulan = (int) $anak->usia_bulan;
        $usiaFormatted = $anak->usia_formatted;

        if ($usiaBulan < 6) {
            $kategoriFase = 'Ibu Menyusui';
            $subFase = "Bayi {$usiaFormatted} • Fase ASI Eksklusif (0–5 Bulan)";
            $fokusNutrisi = 'Pemberian ASI Eksklusif on-demand & pemenuhan gizi ibu menyusui untuk kualitas ASI optimal.';
            $kebutuhanHarian = [
                'Sumber Nutrisi Utama' => '100% ASI Eksklusif (tanpa MPASI/air putih)',
                'Frekuensi Menyusu' => '8 – 12 kali per hari (tiap 2–3 jam)',
                'Kebutuhan Ibu Menyusui' => '+500 kkal/hari & cairan ≥ 3 L/hari',
                'Fokus Gizi Ibu' => 'Laktagogum (daun katuk/kelor), Protein & Lemak Sehat',
            ];
            $anjuranPraktis = [
                'Jangan berikan makanan atau minuman selain ASI sebelum bayi genap berusia 6 bulan.',
                'Ibu menyusui disarankan rutin mengonsumsi protein hewani, sayur pelancar ASI, dan air putih minimal 10–12 gelas/hari.',
                'Pantau kenaikan berat badan bayi setiap bulan di Posyandu sesuai kurva KMS.',
            ];
            $catatanKhusus = 'Karena bayi masih di bawah 6 bulan, sistem menampilkan rekomendasi asupan gizi Ibu Menyusui untuk mendukung kecukupan dan kualitas ASI Eksklusif.';
            $keywords = ['asi', 'katuk', 'kelor', 'almond', 'menyusui', 'hindmilk'];
        } elseif ($usiaBulan <= 8) {
            $kategoriFase = 'Tumbuh Kembang Anak';
            $subFase = "Usia {$usiaFormatted} • MPASI Awal (6–8 Bulan)";
            $fokusNutrisi = 'Pengenalan MPASI padat zat besi dan protein hewani dengan tekstur lumat kental (puree/bubur saring).';
            $kebutuhanHarian = [
                'Energi dari MPASI' => '±200 kkal/hari (selain ASI)',
                'Tekstur Makanan' => 'Bubur kental / lumat halus (disaring)',
                'Frekuensi Makan' => '2–3 kali makan utama + 1–2 selingan',
                'Porsi per Makan' => '2–3 sdm bertahap hingga ½ mangkok (125 ml)',
            ];
            $anjuranPraktis = [
                'Berikan menu lengkap sejak awal MPASI: karbohidrat, protein hewani (hati ayam, telur, ikan), lemak tambahan (minyak/santan), dan sedikit sayur.',
                'Pastikan tekstur cukup kental (tidak menetes cepat dari sendok), bukan kuah encer.',
                'Terapkan pemberian makan responsif dan hindari penambahan gula/garam berlebih.',
            ];
            $catatanKhusus = 'Usia 6–8 bulan adalah masa krusial pencegahan anemia defisiensi besi dan stunting. Utamakan sumber zat besi heme seperti hati ayam dan telur.';
            $keywords = ['6 bulan', 'lumat', 'bubur', 'hati ayam', 'telur puyuh', 'mpasi'];
        } elseif ($usiaBulan <= 11) {
            $kategoriFase = 'Tumbuh Kembang Anak';
            $subFase = "Usia {$usiaFormatted} • MPASI Lanjut (9–11 Bulan)";
            $fokusNutrisi = 'Peningkatan tekstur ke cincang halus/kasar & finger food untuk melatih keterampilan mengunyah dan motorik.';
            $kebutuhanHarian = [
                'Energi dari MPASI' => '±300 kkal/hari (selain ASI)',
                'Tekstur Makanan' => 'Cincang halus / lembek & finger food',
                'Frekuensi Makan' => '3–4 kali makan utama + 1–2 selingan',
                'Porsi per Makan' => '½ mangkok berukuran 250 ml (125 ml)',
            ];
            $anjuranPraktis = [
                'Naikkan tekstur bertahap dari bubur saring ke nasi tim atau bahan cincang halus agar anak terlatih mengunyah.',
                'Sediakan finger food sehat ukuran genggaman untuk melatih koordinasi tangan-mulut.',
                'Utamakan protein hewani bervariasi (ikan salmon/kembung, daging cincang, telur) untuk DHA & zinc.',
            ];
            $catatanKhusus = 'Jangan menunda naik tekstur setelah usia 9 bulan agar anak tidak mengalami kesulitan mengunyah di usia batita.';
            $keywords = ['9-24 bulan', 'cincang', 'finger food', 'tim', 'salmon', 'bola daging'];
        } elseif ($usiaBulan <= 23) {
            $kategoriFase = 'Tumbuh Kembang Anak';
            $subFase = "Usia {$usiaFormatted} • Baduta (12–23 Bulan)";
            $fokusNutrisi = 'Transisi ke makanan keluarga padat energi dan protein hewani tinggi di puncak periode 1000 HPK.';
            $kebutuhanHarian = [
                'Energi dari Makanan' => '±550 kkal/hari + ASI/susu',
                'Tekstur Makanan' => 'Makanan keluarga diiris kecil, tidak pedas',
                'Frekuensi Makan' => '3–4 kali makan utama + 1–2 selingan bergizi',
                'Porsi per Makan' => '¾ hingga 1 mangkok (175–250 ml)',
            ];
            $anjuranPraktis = [
                'Anak sudah bisa menyantap menu keluarga yang dipotong sesuai kemampuan kunyah dengan bumbu ringan.',
                'Berikan minimal 2 jenis protein hewani per hari (telur + ikan/daging) untuk mengejar tinggi badan optimal.',
                'Jadwalkan jam makan teratur (feeding rules) maksimal 30 menit tanpa distraksi gawai.',
            ];
            $catatanKhusus = 'Usia 12–23 bulan merupakan fase akhir periode emas 1000 Hari Pertama Kehidupan yang sangat menentukan pencegahan stunting.';
            $keywords = ['12-24', 'finger food', 'perkedel', 'bola daging', 'protein hewani', 'stunting'];
        } elseif ($usiaBulan <= 59) {
            $kategoriFase = 'Tumbuh Kembang Anak';
            $subFase = "Usia {$usiaFormatted} • Balita (2–5 Tahun)";
            $fokusNutrisi = 'Gizi seimbang Isi Piringku Balita untuk pertumbuhan tinggi badan, tulang kuat, dan daya tahan tubuh.';
            $kebutuhanHarian = [
                'Kebutuhan Energi' => '1.125 – 1.400 kkal/hari',
                'Protein Harian' => '20 – 25 g/hari (utamakan hewani)',
                'Frekuensi Makan' => '3 kali makan utama + 2 selingan sehat',
                'Kalsium & Serat' => 'Kalsium 650–1.000 mg & sayur/buah harian',
            ];
            $anjuranPraktis = [
                'Sajikan sarapan tinggi protein dan kolin sebelum anak beraktivitas atau bermain.',
                'Batasi jajanan manis/kemasan dan ganti selingan dengan puding buah, susu UHT, atau perkedel daging.',
                'Biasakan anak minum air putih cukup untuk mencegah sembelit.',
            ];
            $catatanKhusus = 'Pantau berat dan tinggi badan balita rutin setiap bulan agar potensi tinggi badan maksimal tercapai.';
            $keywords = ['balita', 'puding', 'telur', 'kalsium', 'serat', 'protein'];
        } else {
            $kategoriFase = 'Tumbuh Kembang Anak';
            $subFase = "Usia {$usiaFormatted} • Anak Usia ≥ 5 Tahun";
            $fokusNutrisi = 'Asupan energi seimbang, zat besi, kalsium, dan protein untuk mendukung konsentrasi belajar dan aktivitas fisik.';
            $kebutuhanHarian = [
                'Kebutuhan Energi' => '1.400 – 1.800 kkal/hari',
                'Protein Harian' => '25 – 40 g/hari',
                'Frekuensi Makan' => '3 kali makan utama + 1–2 bekal sehat',
                'Mikronutrien Kunci' => 'Zat Besi, Kalsium, Omega-3 & Serat',
            ];
            $anjuranPraktis = [
                'Pastikan anak selalu sarapan bergizi seimbang sebelum berangkat sekolah.',
                'Sertakan lauk hewani (ikan, daging, telur) serta sayur dan buah setiap hari.',
                'Siapkan camilan sehat kaya serat dan kalsium sebagai pengganti makanan cepat saji.',
            ];
            $catatanKhusus = 'Rekomendasi difokuskan pada pemeliharaan gizi seimbang anak aktif dan pencegahan anemia/kurang gizi.';
            $keywords = ['protein', 'kalsium', 'serat', 'omega-3', 'daging'];
        }

        $rekomendasis = $withRekomendasi
            ? $this->queryDanUrutkanNutrisi($kategoriFase, $keywords)
            : collect();

        return [
            'subjek' => 'anak',
            'subjek_info' => self::SUBJEK_LIST['anak'],
            'data_lengkap' => true,
            'missing_fields' => [],
            'lengkapi_url' => route('data-anak.index'),
            'ringkasan_status' => "{$anak->nama} ({$usiaFormatted})",
            'profil_subjek' => [
                'nama' => $anak->nama,
                'detail_usia' => "{$usiaFormatted} ({$anak->kategori_usia})",
                'status_label' => $anak->kategori_usia,
                'usia_bulan' => $usiaBulan,
                'jenis_kelamin' => $anak->jenis_kelamin,
            ],
            'kategori_fase' => $kategoriFase,
            'sub_fase' => $subFase,
            'fokus_nutrisi' => $fokusNutrisi,
            'kebutuhan_harian' => $kebutuhanHarian,
            'anjuran_praktis' => $anjuranPraktis,
            'catatan_khusus' => $catatanKhusus,
            'rekomendasis' => $rekomendasis,
            'daftar_anak' => $anaks,
            'selected_anak_id' => $anak->id,
        ];
    }

    /**
     * Query rekomendasi nutrisi dari basis data dan urutkan berdasarkan relevansi sub-fase.
     */
    protected function queryDanUrutkanNutrisi(string $kategoriFase, array $priorityKeywords): Collection
    {
        $items = InformasiNutrisi::where('kategori_fase', $kategoriFase)
            ->orderBy('created_at', 'desc')
            ->orderBy('id', 'desc')
            ->get();

        return $items->map(function (InformasiNutrisi $item) use ($priorityKeywords) {
            $haystack = strtolower(implode(' ', [
                $item->nama_bahan_menu,
                $item->kandungan_gizi,
                $item->saran_penggunaan,
                $item->deskripsi_manfaat ?? '',
                $item->kategori_kondisi,
            ]));

            $score = 0;
            foreach ($priorityKeywords as $kw) {
                if (str_contains($haystack, strtolower($kw))) {
                    $score++;
                }
            }

            $item->setAttribute('skor_relevansi', $score);
            $item->setAttribute('prioritas_fase', $score > 0);
            return $item;
        })->sortByDesc('skor_relevansi')->values();
    }

    /**
     * Struktur respon standar saat data subjek pengguna belum lengkap.
     */
    protected function buildIncompleteResult(string $subjek, array $missingFields, string $lengkapiUrl): array
    {
        return [
            'subjek' => $subjek,
            'subjek_info' => self::SUBJEK_LIST[$subjek],
            'data_lengkap' => false,
            'missing_fields' => $missingFields,
            'lengkapi_url' => $lengkapiUrl,
            'ringkasan_status' => 'Data belum lengkap',
            'profil_subjek' => null,
            'kategori_fase' => null,
            'sub_fase' => null,
            'fokus_nutrisi' => null,
            'kebutuhan_harian' => [],
            'anjuran_praktis' => [],
            'catatan_khusus' => null,
            'rekomendasis' => collect(),
            'daftar_anak' => collect(),
            'selected_anak_id' => null,
        ];
    }
}
