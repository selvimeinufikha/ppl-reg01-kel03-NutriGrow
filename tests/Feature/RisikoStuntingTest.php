<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RisikoStuntingTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();
        $this->user = User::factory()->create([
            'name'  => 'Sarah Rahmawati',
            'email' => 'sarah@nutrigrow.id',
            'role'  => 'user',
        ]);
    }

    /**
     * Test 1: Halaman kategori risiko stunting dapat diakses ketika user belum memiliki anak.
     */
    public function test_halaman_risiko_stunting_dapat_diakses_saat_belum_ada_anak(): void
    {
        $response = $this->actingAs($this->user)->get(route('risiko-stunting.index'));

        $response->assertStatus(200);
        $response->assertSee('Risiko Stunting');
        $response->assertSee('Data Anak &amp; Pengukuran Belum Tersedia', false);
        $response->assertSee('Lengkapi Data Anak');
    }

    /**
     * Acceptance Criterion:
     * Jika data pengukuran belum ada, tampil pesan agar data dilengkapi lebih dulu.
     */
    public function test_jika_data_pengukuran_belum_ada_tampil_pesan_lengkapi_data(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Aisyah Putri Rahmawati',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 3.10,
            'panjang_lahir' => 49.0,
        ]);

        $response = $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));

        $response->assertStatus(200);
        $response->assertSee('Aisyah Putri Rahmawati');
        $response->assertSee('Data Belum Cukup');
        $response->assertSee('Data Pengukuran Belum Tersedia');
        $response->assertSee('Lengkapi Data Anak');
    }

    /**
     * Acceptance Criterion:
     * Sistem menghitung kategori dari tinggi badan menurut umur, berat badan menurut umur,
     * berat dan panjang lahir, serta kondisi ibu saat hamil (kasus Normal / Risiko Rendah).
     */
    public function test_kategori_risiko_rendah_saat_semua_indikator_normal(): void
    {
        $kehamilan = Kehamilan::create([
            'user_id'        => $this->user->id,
            'gravida'        => 'G1P0A0',
            'hpht'           => Carbon::now()->subMonths(27)->format('Y-m-d'),
            'status'         => 'melahirkan',
            'tinggi_badan'   => 158.0,
            'lila_pra_hamil' => 25.5,
        ]);

        PemeriksaanKehamilan::create([
            'kehamilan_id'         => $kehamilan->id,
            'user_id'              => $this->user->id,
            'tgl_periksa'          => Carbon::now()->subMonths(20)->format('Y-m-d'),
            'usia_gestasi_minggu'  => 28,
            'trimester'            => 3,
            'berat_badan'          => 60.0,
            'tekanan_darah'        => '115/75',
            'lila'                 => 25.5,
            'hb'                   => 12.4,
            'sistol'               => 115,
            'diastol'              => 75,
            'status_kek'           => 'normal',
            'status_anemia'        => 'normal',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko'    => 'Normal',
        ]);

        $tglLahir = Carbon::now()->subMonths(18)->format('Y-m-d');
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'kehamilan_id'  => $kehamilan->id,
            'nama'          => 'Nadia Putri',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => $tglLahir,
            'berat_lahir'   => 3.20,
            'panjang_lahir' => 50.0,
        ]);

        // Usia 18 bulan Perempuan: median BB 10.2 kg, median TB 80.7 cm
        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 10.4,
            'tinggi_badan'        => 81.2,
            'faskes_pemeriksa'    => 'Posyandu Melati 1',
        ]);

        $response = $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));

        $response->assertStatus(200);
        $response->assertSee('Nadia Putri');
        $response->assertSee('Risiko Rendah (Normal)');
        $response->assertSee('Tinggi Badan menurut Umur (TB/U)');
        $response->assertSee('Berat Badan menurut Umur (BB/U)');
        $response->assertSee('Berat &amp; Panjang Lahir', false);
        $response->assertSee('Kondisi Ibu Saat Hamil');
        $response->assertSee('Kelahiran Normal');
        $response->assertSee('Kondisi Ibu Baik');
    }

    /**
     * Acceptance Criterion:
     * TB/U di bawah -2 SD menghasilkan kategori Risiko Tinggi.
     */
    public function test_kategori_risiko_tinggi_saat_tb_u_di_bawah_minus_2_sd(): void
    {
        $tglLahir = Carbon::now()->subMonths(18)->format('Y-m-d');
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Bima Pratama',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => $tglLahir,
            'berat_lahir'   => 3.00,
            'panjang_lahir' => 49.0,
        ]);

        // Usia 18 bulan Laki-laki: -2 SD TB/U adalah 76.9 cm -> 73.0 cm adalah < -3 SD / Stunting
        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 9.2,
            'tinggi_badan'        => 73.0,
            'faskes_pemeriksa'    => 'Puskesmas Sejahtera',
        ]);

        $response = $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));

        $response->assertStatus(200);
        $response->assertSee('Bima Pratama');
        $response->assertSee('Risiko Tinggi');
    }

    /**
     * Acceptance Criterion:
     * Faktor berat & panjang lahir (BBLR & panjang lahir pendek) serta kondisi ibu saat hamil (KEK & Anemia)
     * berkontribusi dalam penentuan kategori risiko (Waspada / Risiko Tinggi).
     */
    public function test_faktor_kelahiran_dan_kondisi_ibu_hamil_meningkatkan_kategori_risiko(): void
    {
        $kehamilan = Kehamilan::create([
            'user_id'        => $this->user->id,
            'gravida'        => 'G1P0A0',
            'hpht'           => Carbon::now()->subMonths(21)->format('Y-m-d'),
            'status'         => 'melahirkan',
            'tinggi_badan'   => 143.0,
            'lila_pra_hamil' => 22.0, // KEK
        ]);

        PemeriksaanKehamilan::create([
            'kehamilan_id'         => $kehamilan->id,
            'user_id'              => $this->user->id,
            'tgl_periksa'          => Carbon::now()->subMonths(14)->format('Y-m-d'),
            'usia_gestasi_minggu'  => 24,
            'trimester'            => 2,
            'berat_badan'          => 48.0,
            'tekanan_darah'        => '110/70',
            'lila'                 => 22.0,
            'hb'                   => 9.2, // Anemia Sedang
            'sistol'               => 110,
            'diastol'              => 70,
            'status_kek'           => 'risiko_kek',
            'status_anemia'        => 'anemia_sedang',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko'    => 'Risiko KEK, Anemia Sedang',
        ]);

        $tglLahir = Carbon::now()->subMonths(12)->format('Y-m-d');
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'kehamilan_id'  => $kehamilan->id,
            'nama'          => 'Raka Wijaya',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => $tglLahir,
            'berat_lahir'   => 2.20, // BBLR (< 2.5 kg)
            'panjang_lahir' => 46.0, // Panjang lahir pendek (< 48 cm)
        ]);

        // Usia 12 bulan Laki-laki: median BB 9.6 kg, median TB 75.7 cm
        // Antropometri kini normal, namun BBLR + panjang lahir pendek + ibu KEK & Anemia => Risiko Tinggi / Waspada
        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 12,
            'berat_badan'         => 9.4,
            'tinggi_badan'        => 75.0,
            'faskes_pemeriksa'    => 'Posyandu Mawar 1',
        ]);

        $response = $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));

        $response->assertStatus(200);
        $response->assertSee('Raka Wijaya');
        $response->assertSee('Risiko Tinggi');
        $response->assertSee('Ada Faktor Risiko Lahir');
        $response->assertSee('Ada Faktor Risiko Maternal');
    }

    /**
     * Acceptance Criterion:
     * BB/U gizi kurang atau riwayat BBLR menghasilkan kategori Waspada (Risiko Sedang).
     */
    public function test_kategori_waspada_saat_bb_u_kurang_atau_riwayat_bblr(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Daffa Alfarizi',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 2.30, // BBLR (+2 skor)
            'panjang_lahir' => 48.5, // Normal
        ]);

        // Usia 18 bulan Laki-laki: TB normal (82.0 cm), BB sedikit di bawah median (9.9 kg -> masih >= -2 SD)
        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 9.9,
            'tinggi_badan'        => 82.0,
            'faskes_pemeriksa'    => 'Posyandu Melati 1',
        ]);

        $response = $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));

        $response->assertStatus(200);
        $response->assertSee('Daffa Alfarizi');
        $response->assertSee('Waspada — Risiko Sedang');
        $response->assertSee('Ada Faktor Risiko Lahir');
    }

    /**
     * Integrasi dengan Data Anak & isolasi kepemilikan anak antar akun.
     */
    public function test_integrasi_hasil_risiko_stunting_pada_halaman_data_anak_dan_isolasi_user(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Siti Zahra',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(12)->format('Y-m-d'),
            'berat_lahir'   => 3.10,
            'panjang_lahir' => 49.5,
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 12,
            'berat_badan'         => 8.9,
            'tinggi_badan'        => 74.0,
        ]);

        // Halaman Data Anak menampilkan badge kategori risiko stunting & link ke /risiko-stunting
        $dataAnakResponse = $this->actingAs($this->user)->get(route('data-anak.index'));
        $dataAnakResponse->assertStatus(200);
        $dataAnakResponse->assertSee('Kategori Risiko Stunting');
        $dataAnakResponse->assertSee('Risiko Rendah (Normal)');
        $dataAnakResponse->assertSee(route('risiko-stunting.index', ['anak_id' => $anak->id]));

        // Akun lain tidak boleh melihat data anak milik user ini
        $otherUser = User::factory()->create(['role' => 'user']);
        $otherResponse = $this->actingAs($otherUser)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));
        $otherResponse->assertStatus(200);
        $otherResponse->assertDontSee('Siti Zahra');
        $otherResponse->assertSee('Data Anak &amp; Pengukuran Belum Tersedia', false);
    }

    // ─── PBI-047: Alasan Risiko & Saran Tindak Lanjut ────────────────────────

    /**
     * PBI-047 Acceptance Criteria:
     * - Hasil menampilkan alasan penilaian dan saran tindak lanjut.
     * - Hasil diberi keterangan sebagai peringatan dini, bukan diagnosis medis.
     */
    public function test_halaman_detail_menampilkan_alasan_risiko_saran_tindak_lanjut_dan_keterangan_peringatan_dini(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Tariq Ramadhan',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 3.10,
            'panjang_lahir' => 49.0,
        ]);

        // TB/U di bawah -2 SD => Risiko Tinggi
        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 9.3,
            'tinggi_badan'        => 73.2,
            'faskes_pemeriksa'    => 'Posyandu Melati 1',
        ]);

        $response = $this->actingAs($this->user)->get(route('risiko-stunting.detail', ['anak' => $anak->id]));

        $response->assertStatus(200);
        $response->assertSee('Detail Alasan Risiko &amp; Saran Tindak Lanjut', false);
        $response->assertSee('Alasan Penilaian Risiko');
        $response->assertSee('Saran Tindak Lanjut');
        $response->assertSee('Hasil ini merupakan peringatan dini, bukan diagnosis medis.');
        $response->assertSee('Peringatan Dini • Bukan Diagnosis Medis');
        $response->assertSee('Konsultasi &amp; Evaluasi Klinis Segera ke Puskesmas / Dokter Anak', false);
        $response->assertSee('Intervensi Nutrisi Tinggi Protein Hewani &amp; Energi Padat Gizi', false);
    }

    /**
     * PBI-047: Saran tindak lanjut menyesuaikan kategori Waspada dan Risiko Rendah.
     */
    public function test_saran_tindak_lanjut_menyesuaikan_kategori_waspada_dan_normal(): void
    {
        $anakWaspada = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Kiki Amalia',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 2.35, // BBLR => Waspada
            'panjang_lahir' => 49.0,
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id'             => $anakWaspada->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 10.0,
            'tinggi_badan'        => 80.5,
        ]);

        $waspadaRes = $this->actingAs($this->user)->get(route('risiko-stunting.detail', ['anak' => $anakWaspada->id]));
        $waspadaRes->assertStatus(200);
        $waspadaRes->assertSee('Evaluasi Pola Makan &amp; Konsultasi Gizi di Posyandu / Puskesmas', false);
        $waspadaRes->assertSee('Pendampingan Kejar Tumbuh (Catch-Up Growth) Riwayat Lahir');

        $anakNormal = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Laila Sari',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 3.20,
            'panjang_lahir' => 50.0,
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id'             => $anakNormal->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 10.3,
            'tinggi_badan'        => 81.0,
        ]);

        $normalRes = $this->actingAs($this->user)->get(route('risiko-stunting.detail', ['anak' => $anakNormal->id]));
        $normalRes->assertStatus(200);
        $normalRes->assertSee('Pertahankan Gizi Seimbang &amp; Protein Hewani Harian', false);
        $normalRes->assertSee('Hasil ini merupakan peringatan dini, bukan diagnosis medis.');
    }

    /**
     * PBI-047: Endpoint JSON mengembalikan alasan penilaian, saran tindak lanjut, dan keterangan peringatan dini.
     */
    public function test_endpoint_json_detail_risiko_mengembalikan_alasan_saran_dan_peringatan_dini(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Farhan Hakim',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(12)->format('Y-m-d'),
            'berat_lahir'   => 3.10,
            'panjang_lahir' => 49.0,
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 12,
            'berat_badan'         => 9.6,
            'tinggi_badan'        => 75.7,
        ]);

        $response = $this->actingAs($this->user)
            ->getJson(route('risiko-stunting.detail', ['anak' => $anak->id]));

        $response->assertStatus(200)
            ->assertJsonPath('success', true)
            ->assertJsonPath('keterangan_peringatan_dini.judul', 'Hasil ini merupakan peringatan dini, bukan diagnosis medis.')
            ->assertJsonStructure([
                'success',
                'anak' => ['id', 'nama', 'usia', 'jenis_kelamin'],
                'kategori_risiko',
                'kategori_key',
                'alasan_penilaian' => ['ringkasan', 'skor_risiko', 'pemicu_utama', 'rincian'],
                'saran_tindak_lanjut',
                'keterangan_peringatan_dini' => ['badge', 'judul', 'isi'],
            ]);
    }

    // ─── PBI-048: Peringatan Risiko & Rekomendasi Layanan ────────────────────

    /**
     * PBI-048 Acceptance Criteria #1 & #2:
     * - Notifikasi dikirim saat risiko sedang (Waspada) terdeteksi.
     * - Peringatan menyediakan tautan ke fitur layanan kesehatan terdekat.
     */
    public function test_notifikasi_dikirim_saat_risiko_sedang_dan_menyediakan_tautan_layanan(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Naufal Azka',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 2.30, // BBLR => Waspada (risiko sedang)
            'panjang_lahir' => 48.5,
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 9.9,
            'tinggi_badan'        => 82.0,
        ]);

        $response = $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));

        $expectedLayananUrl = route('layanan-kesehatan.index', [
            'anak_id'  => $anak->id,
            'kategori' => 'waspada',
        ]);

        $response->assertStatus(200);
        $response->assertSee('Peringatan Risiko Sedang (Waspada)');
        $response->assertSee('Cari Layanan Kesehatan Terdekat');
        $response->assertSee($expectedLayananUrl);

        // Pastikan notifikasi tersimpan di database user (1 notifikasi)
        $this->assertEquals(1, $this->user->unreadNotifications()->count());

        // Refresh ulang tidak membuat duplikasi notifikasi
        $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]));
        $this->assertEquals(1, $this->user->unreadNotifications()->count());
    }

    /**
     * PBI-048 Acceptance Criteria #1 & #2:
     * - Notifikasi dikirim saat risiko tinggi terdeteksi dan muncul di dashboard pengguna.
     */
    public function test_notifikasi_dikirim_saat_risiko_tinggi_dan_tampil_di_dashboard(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Zahra Melati',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 3.00,
            'panjang_lahir' => 49.0,
        ]);

        // TB/U di bawah -2 SD => Risiko Tinggi
        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 8.8,
            'tinggi_badan'        => 72.0,
        ]);

        $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]))
            ->assertStatus(200)
            ->assertSee('Peringatan Risiko Tinggi');

        $this->assertEquals(1, $this->user->unreadNotifications()->count());

        // Notifikasi tersimpan dengan tautan layanan kesehatan terdekat & dashboard tetap dapat diakses
        $notifData = $this->user->unreadNotifications()->first()?->data ?? [];
        $this->assertStringContainsString('Zahra Melati', (string) ($notifData['judul'] ?? ''));
        $this->assertNotEmpty($notifData['layanan_url'] ?? '');

        $dashboardRes = $this->actingAs($this->user)->get(route('dashboard.pengguna'));
        $dashboardRes->assertStatus(200);

        $notifikasiPage = $this->actingAs($this->user)->get(route('notifikasi.index'));
        $notifikasiPage->assertStatus(200);
        $notifikasiPage->assertSee('Zahra Melati');
    }

    /**
     * PBI-048: Notifikasi TIDAK dikirim jika kategori adalah Risiko Rendah (Normal).
     */
    public function test_notifikasi_tidak_dikirim_saat_risiko_rendah(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Bagas Pratama',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir'   => 3.20,
            'panjang_lahir' => 50.0,
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id'             => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->format('Y-m-d'),
            'usia_bulan'          => 18,
            'berat_badan'         => 11.0,
            'tinggi_badan'        => 82.5,
        ]);

        $this->actingAs($this->user)->get(route('risiko-stunting.index', ['anak_id' => $anak->id]))
            ->assertStatus(200)
            ->assertDontSee('Peringatan Risiko Tinggi')
            ->assertDontSee('Peringatan Risiko Sedang (Waspada)');

        $this->assertEquals(0, $this->user->unreadNotifications()->count());
    }

    /**
     * PBI-048: Tautan menuju halaman layanan kesehatan terdekat berfungsi dengan baik.
     */
    public function test_tautan_layanan_kesehatan_terdekat_dapat_diakses_dan_menampilkan_faskes(): void
    {
        $anak = Anak::create([
            'user_id'       => $this->user->id,
            'nama'          => 'Citra Lestari',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(12)->format('Y-m-d'),
            'berat_lahir'   => 2.25,
            'panjang_lahir' => 48.5,
        ]);

        $response = $this->actingAs($this->user)->get(
            route('layanan-kesehatan.index', [
                'anak_id'  => $anak->id,
                'kategori' => 'waspada',
            ])
        );

        $response->assertStatus(200);
        $response->assertSee('Layanan Kesehatan Terdekat');
        $response->assertSee('Fasilitas Kesehatan yang Disarankan untuk Citra Lestari');
        $response->assertSee('Buka Peta Lokasi');
    }
}
