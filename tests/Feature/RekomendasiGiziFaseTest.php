<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\InformasiNutrisi;
use App\Models\Kehamilan;
use App\Models\Pasangan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekomendasiGiziFaseTest extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected function setUp(): void
    {
        parent::setUp();

        $this->user = User::factory()->create([
            'name' => 'Ibu Nadia Pratama',
            'email' => 'nadia@nutrigrow.id',
            'role' => 'user',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Jus Alpukat & Biji Labu Prakonsepsi',
            'kategori_fase' => 'Persiapan Kehamilan',
            'kategori_kondisi' => 'Zat Gizi',
            'kandungan_gizi' => 'Asam Folat, Vitamin E, Zinc',
            'saran_penggunaan' => 'Konsumsi rutin sebelum program kehamilan untuk kualitas sel telur.',
            'deskripsi_manfaat' => 'Antioksidan alami untuk masa prakonsepsi.',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Ikan Kembung & Telur Rebus Bumil',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Makanan Bergizi',
            'kandungan_gizi' => 'DHA, Zat Besi, Kalsium, Omega-3',
            'saran_penggunaan' => 'Konsumsi harian pada trimester 2 untuk mencegah anemia dan dukung otak janin.',
            'deskripsi_manfaat' => 'Mendukung tumbuh kembang janin selama masa kehamilan.',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Sayur Daun Katuk & Ikan Gabus Busui',
            'kategori_fase' => 'Ibu Menyusui',
            'kategori_kondisi' => 'Makanan Bergizi',
            'kandungan_gizi' => 'Laktagogum, Albumin, Kalsium',
            'saran_penggunaan' => 'Meningkatkan produksi dan kualitas ASI eksklusif bayi 0-5 bulan.',
            'deskripsi_manfaat' => 'Mendukung kebutuhan ASI bayi usia di bawah 6 bulan.',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Bubur Tim Hati Ayam MPASI',
            'kategori_fase' => 'Tumbuh Kembang Anak',
            'kategori_kondisi' => 'Pencegahan Stunting',
            'kandungan_gizi' => 'Zat Besi Heme, Protein Hewani, Vitamin A',
            'saran_penggunaan' => 'Berikan tekstur lumat kental untuk MPASI anak mulai usia 6 bulan.',
            'deskripsi_manfaat' => 'Mencegah anemia dan stunting pada masa MPASI.',
        ]);
    }

    public function test_tamu_diarahkan_ke_login_saat_mengakses_rekomendasi_fase(): void
    {
        $response = $this->get(route('rekomendasi-nutrisi.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_halaman_awal_menampilkan_tiga_pilihan_subjek(): void
    {
        $response = $this->actingAs($this->user)->get(route('rekomendasi-nutrisi.index'));

        $response->assertStatus(200);
        $response->assertSee('Rekomendasi Asupan Gizi Berdasarkan Fase');
        $response->assertSee('Pasangan Pra-Hamil');
        $response->assertSee('Ibu Hamil');
        $response->assertSee('Anak');
        $response->assertSee('Pilih Subjek Terlebih Dahulu');
    }

    public function test_validasi_data_belum_cukup_meminta_melengkapi_data_untuk_setiap_subjek(): void
    {
        // 1. Pasangan Pra-Hamil tanpa data pasangan
        $respPasangan = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'pasangan_pra_hamil']));
        $respPasangan->assertStatus(200);
        $respPasangan->assertSee('Lengkapi Data Terlebih Dahulu');
        $respPasangan->assertSee('Lengkapi Data Pasangan');
        $respPasangan->assertDontSee('Jus Alpukat & Biji Labu Prakonsepsi');

        // 2. Ibu Hamil tanpa data kehamilan aktif
        $respHamil = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'ibu_hamil']));
        $respHamil->assertStatus(200);
        $respHamil->assertSee('Lengkapi Data Terlebih Dahulu');
        $respHamil->assertSee('Lengkapi Data Kehamilan');
        $respHamil->assertDontSee('Ikan Kembung & Telur Rebus Bumil');

        // 3. Ibu Hamil punya record kehamilan tetapi HPHT kosong
        Kehamilan::create([
            'user_id' => $this->user->id,
            'kehamilan_ke' => 1,
            'status' => 'berlangsung',
            'hpht' => null,
        ]);
        $respHamilTanpaHpht = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'ibu_hamil']));
        $respHamilTanpaHpht->assertStatus(200);
        $respHamilTanpaHpht->assertSee('Tanggal HPHT');
        $respHamilTanpaHpht->assertDontSee('Ikan Kembung & Telur Rebus Bumil');

        // 4. Anak tanpa data anak
        $respAnak = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'anak']));
        $respAnak->assertStatus(200);
        $respAnak->assertSee('Lengkapi Data Terlebih Dahulu');
        $respAnak->assertSee('Lengkapi Data Anak');
        $respAnak->assertDontSee('Bubur Tim Hati Ayam MPASI');
    }

    public function test_rekomendasi_pasangan_pra_hamil_sesuai_usia_saat_data_lengkap(): void
    {
        Pasangan::create([
            'user_id' => $this->user->id,
            'nama' => 'Budi Pratama',
            'nama_lengkap' => 'Budi Pratama',
            'tanggal_lahir' => Carbon::now()->subYears(29)->format('Y-m-d'),
            'status_pasangan' => 'calon_suami',
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'pasangan_pra_hamil']));

        $response->assertStatus(200);
        $response->assertSee('Prakonsepsi Usia Reproduksi Optimal (20–34 Tahun)');
        $response->assertSee('Budi Pratama');
        $response->assertSee('Jus Alpukat & Biji Labu Prakonsepsi');
        $response->assertDontSee('Ikan Kembung & Telur Rebus Bumil');
        $response->assertDontSee('Bubur Tim Hati Ayam MPASI');
    }

    public function test_rekomendasi_ibu_hamil_sesuai_trimester_berdasarkan_hpht(): void
    {
        Kehamilan::create([
            'user_id' => $this->user->id,
            'kehamilan_ke' => 1,
            'status' => 'berlangsung',
            'hpht' => Carbon::now()->subWeeks(20)->format('Y-m-d'),
        ]);

        $response = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'ibu_hamil']));

        $response->assertStatus(200);
        $response->assertSee('Trimester 2');
        $response->assertSee('+300 kkal/hari');
        $response->assertSee('Ikan Kembung & Telur Rebus Bumil');
        $response->assertDontSee('Jus Alpukat & Biji Labu Prakonsepsi');
        $response->assertDontSee('Bubur Tim Hati Ayam MPASI');
    }

    public function test_rekomendasi_anak_sesuai_usia_bulan_dan_pemilihan_multi_anak(): void
    {
        $bayi = Anak::create([
            'user_id' => $this->user->id,
            'nama' => 'Bayi Lala',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(3)->format('Y-m-d'),
        ]);

        $mpasiAnak = Anak::create([
            'user_id' => $this->user->id,
            'nama' => 'Adik Kenzo',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::now()->subMonths(8)->format('Y-m-d'),
        ]);

        // Anak usia 3 bulan -> ASI Eksklusif (kategori Ibu Menyusui)
        $respBayi = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'anak', 'anak_id' => $bayi->id]));
        $respBayi->assertStatus(200);
        $respBayi->assertSee('Fase ASI Eksklusif (0–5 Bulan)');
        $respBayi->assertSee('Sayur Daun Katuk & Ikan Gabus Busui');
        $respBayi->assertDontSee('Bubur Tim Hati Ayam MPASI');

        // Anak usia 8 bulan -> MPASI Awal (kategori Tumbuh Kembang Anak)
        $respMpasi = $this->actingAs($this->user)
            ->get(route('rekomendasi-nutrisi.index', ['subjek' => 'anak', 'anak_id' => $mpasiAnak->id]));
        $respMpasi->assertStatus(200);
        $respMpasi->assertSee('MPASI Awal (6–8 Bulan)');
        $respMpasi->assertSee('Bubur Tim Hati Ayam MPASI');
        $respMpasi->assertDontSee('Sayur Daun Katuk & Ikan Gabus Busui');
    }

    public function test_pencarian_dan_filter_kondisi_berfungsi_pada_halaman_rekomendasi_fase(): void
    {
        Kehamilan::create([
            'user_id' => $this->user->id,
            'kehamilan_ke' => 1,
            'status' => 'berlangsung',
            'hpht' => Carbon::now()->subWeeks(10)->format('Y-m-d'),
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Yoghurt Stroberi & Chia',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Zat Gizi',
            'kandungan_gizi' => 'Kalsium, Probiotik',
            'saran_penggunaan' => 'Camilan sore ibu hamil.',
        ]);

        $response = $this->actingAs($this->user)->get(route('rekomendasi-nutrisi.index', [
            'subjek' => 'ibu_hamil',
            'kondisi' => 'Zat Gizi',
            'q' => 'Yoghurt',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Yoghurt Stroberi &amp; Chia', false);
        $response->assertDontSee('Ikan Kembung & Telur Rebus Bumil');
    }
}
