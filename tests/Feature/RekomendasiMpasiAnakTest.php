<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\InformasiNutrisi;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekomendasiMpasiAnakTest extends TestCase
{
    use RefreshDatabase;

    protected User $parent;

    protected function setUp(): void
    {
        parent::setUp();

        $this->parent = User::factory()->create([
            'name' => 'Ibu Rina Balita',
            'email' => 'rina.balita@nutrigrow.id',
            'role' => 'user',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Sayur Daun Katuk & Ikan Gabus Pelancar ASI',
            'kategori_fase' => 'Ibu Menyusui',
            'kategori_kondisi' => 'Makanan Bergizi',
            'kandungan_gizi' => 'Senyawa Laktagogum, Albumin 21%, Kalsium',
            'saran_penggunaan' => 'Untuk ibu menyusui bayi 0-5 bulan agar ASI eksklusif lancar.',
            'deskripsi_manfaat' => 'Mendukung produksi ASI eksklusif.',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Bubur Tim Hati Ayam & Telur Puyuh',
            'kategori_fase' => 'Tumbuh Kembang Anak',
            'kategori_kondisi' => 'Pencegahan Stunting',
            'kandungan_gizi' => 'Zat Besi Heme, Protein Hewani 8g, Zinc, Vitamin A',
            'saran_penggunaan' => 'Berikan tekstur lumat kental untuk MPASI awal usia 6 bulan ke atas.',
            'deskripsi_manfaat' => 'Mencegah anemia dan stunting pada anak usia emas.',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Puding Buah Naga & Susu UHT',
            'kategori_fase' => 'Tumbuh Kembang Anak',
            'kategori_kondisi' => 'Edukasi Gizi',
            'kandungan_gizi' => 'Serat Alami, Kalsium 150mg, Vitamin B3',
            'saran_penggunaan' => 'Camilan selingan sehat tinggi serat untuk balita.',
            'deskripsi_manfaat' => 'Melancarkan pencernaan dan membantu pemenuhan serat anak.',
        ]);
    }

    public function test_tamu_diarahkan_ke_login_saat_mengakses_rekomendasi_mpasi(): void
    {
        $response = $this->get(route('rekomendasi-mpasi.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_orang_tua_belum_punya_data_anak_melihat_empty_state(): void
    {
        $response = $this->actingAs($this->parent)->get(route('rekomendasi-mpasi.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Anak Belum Tersedia');
        $response->assertSee('Tambahkan Data Anak Terlebih Dahulu');
    }

    public function test_rekomendasi_menyesuaikan_umur_dan_status_gizi_terbaru_anak(): void
    {
        $anak = Anak::create([
            'user_id' => $this->parent->id,
            'nama' => 'Adik Zidan',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(7)->format('Y-m-d'),
        ]);

        // Pengukuran lama: Normal
        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->subMonths(2)->format('Y-m-d'),
            'usia_bulan' => 5,
            'berat_badan' => 7.2,
            'tinggi_badan' => 65.0,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        // Pengukuran terbaru: Risiko Stunting & Gizi Kurang
        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => Carbon::now()->subDays(3)->format('Y-m-d'),
            'usia_bulan' => 7,
            'berat_badan' => 6.4,
            'tinggi_badan' => 64.0,
            'z_score_bb_u' => '-2.3 SD (Gizi Kurang)',
            'z_score_tb_u' => '-2.4 SD (Pendek / Stunting)',
            'status_pertumbuhan' => 'Gizi Kurang & Stunting — Perlu Pantauan Intensif',
            'status_type' => 'warning',
        ]);

        $response = $this->actingAs($this->parent)->get(route('rekomendasi-mpasi.index'));

        $response->assertStatus(200);
        // AC #1: Umur & status gizi terbaru terdeteksi
        $response->assertSee('Adik Zidan');
        $response->assertSee('Usia 6–8 Bulan • MPASI Awal (Lumat)');
        $response->assertSee('Gizi Kurang &amp; Stunting — Perlu Pantauan Intensif', false);
        $response->assertSee('Bubur kental / lumat halus');

        // AC #2: Tiap rekomendasi memuat kandungan gizi dan saran penggunaan
        $response->assertSee('Bubur Tim Hati Ayam &amp; Telur Puyuh', false);
        $response->assertSee('Zat Besi Heme, Protein Hewani 8g, Zinc, Vitamin A');
        $response->assertSee('Berikan tekstur lumat kental untuk MPASI awal usia 6 bulan ke atas.');

        // Menu Edukasi Gizi non-stunting tersaring karena status gizi terbaru adalah Stunting & Gizi Kurang
        $response->assertDontSee('Puding Buah Naga &amp; Susu UHT', false);
    }

    public function test_pemilihan_multi_anak_menyesuaikan_usia_bayi_asi_vs_batita(): void
    {
        $bayi = Anak::create([
            'user_id' => $this->parent->id,
            'nama' => 'Bayi Aira',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(4)->format('Y-m-d'),
        ]);

        $batita = Anak::create([
            'user_id' => $this->parent->id,
            'nama' => 'Kakak Rafi',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
        ]);

        // Anak usia 4 bulan -> ASI Eksklusif (Ibu Menyusui)
        $respBayi = $this->actingAs($this->parent)
            ->get(route('rekomendasi-mpasi.index', ['anak_id' => $bayi->id]));
        $respBayi->assertStatus(200);
        $respBayi->assertSee('Usia 0–5 Bulan • ASI Eksklusif');
        $respBayi->assertSee('Sayur Daun Katuk &amp; Ikan Gabus Pelancar ASI', false);
        $respBayi->assertSee('Senyawa Laktagogum, Albumin 21%, Kalsium');
        $respBayi->assertSee('Untuk ibu menyusui bayi 0-5 bulan agar ASI eksklusif lancar.');

        // Anak usia 18 bulan -> Baduta (Tumbuh Kembang Anak)
        $respBatita = $this->actingAs($this->parent)
            ->get(route('rekomendasi-mpasi.index', ['anak_id' => $batita->id]));
        $respBatita->assertStatus(200);
        $respBatita->assertSee('Usia 12–23 Bulan • Baduta (Makanan Keluarga)');
        $respBatita->assertSee('Bubur Tim Hati Ayam &amp; Telur Puyuh', false);
        $respBatita->assertDontSee('Sayur Daun Katuk &amp; Ikan Gabus Pelancar ASI', false);
    }

    public function test_pencarian_dan_filter_kondisi_berfungsi_pada_rekomendasi_mpasi(): void
    {
        $balita = Anak::create([
            'user_id' => $this->parent->id,
            'nama' => 'Adik Kayla',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(26)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($this->parent)->get(route('rekomendasi-mpasi.index', [
            'anak_id' => $balita->id,
            'kondisi' => 'Edukasi Gizi',
            'q' => 'Naga',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Puding Buah Naga &amp; Susu UHT', false);
        $response->assertDontSee('Bubur Tim Hati Ayam &amp; Telur Puyuh', false);
    }
}
