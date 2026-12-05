<?php

namespace Tests\Feature;

use App\Models\InformasiNutrisi;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RekomendasiMakananPemeriksaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $ibu;
    protected User $admin;
    protected Kehamilan $kehamilan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ibu = User::factory()->create([
            'name' => 'Ibu Rina Kusuma',
            'email' => 'rina@nutrigrow.id',
            'role' => 'user',
        ]);

        $this->admin = User::factory()->create([
            'name' => 'dr. Admin Gizi',
            'email' => 'admin.gizi@nutrigrow.id',
            'role' => 'admin',
        ]);

        $this->kehamilan = Kehamilan::create([
            'user_id' => $this->ibu->id,
            'kehamilan_ke' => 1,
            'status' => 'berlangsung',
            'hpht' => Carbon::now()->subWeeks(22)->format('Y-m-d'),
        ]);
    }

    public function test_tamu_diarahkan_ke_login_saat_mengakses_rekomendasi_pemeriksaan(): void
    {
        $response = $this->get(route('rekomendasi-makanan.index'));
        $response->assertRedirect(route('login'));
    }

    public function test_ibu_belum_punya_riwayat_pemeriksaan_menampilkan_empty_state(): void
    {
        $response = $this->actingAs($this->ibu)->get(route('rekomendasi-makanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Belum Ada Hasil Pemeriksaan Kehamilan');
        $response->assertSee('Data Pemeriksaan ANC Terbaru Belum Tersedia');
    }

    public function test_rekomendasi_mengacu_pada_hasil_pemeriksaan_kehamilan_terbaru(): void
    {
        // Pemeriksaan lama: normal
        PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilan->id,
            'user_id' => $this->ibu->id,
            'nakes_id' => $this->admin->id,
            'tgl_periksa' => Carbon::now()->subWeeks(4)->format('Y-m-d'),
            'jam_periksa' => '09:00',
            'usia_gestasi_minggu' => 18,
            'trimester' => 2,
            'berat_badan' => 58.0,
            'tekanan_darah' => '115/75',
            'sistol' => 115,
            'diastol' => 75,
            'lila' => 25.0,
            'hb' => 12.4,
            'status_kek' => 'normal',
            'status_anemia' => 'normal',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko' => 'Normal',
        ]);

        // Pemeriksaan terbaru: Hb rendah (9.2 g/dL)
        PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilan->id,
            'user_id' => $this->ibu->id,
            'nakes_id' => $this->admin->id,
            'tgl_periksa' => Carbon::now()->subDays(2)->format('Y-m-d'),
            'jam_periksa' => '10:30',
            'usia_gestasi_minggu' => 22,
            'trimester' => 2,
            'berat_badan' => 59.5,
            'tekanan_darah' => '110/70',
            'sistol' => 110,
            'diastol' => 70,
            'lila' => 24.5,
            'hb' => 9.2,
            'status_kek' => 'normal',
            'status_anemia' => 'anemia_sedang',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko' => 'Anemia Sedang',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Sup Daging Sapi & Tomat Kaya Zat Besi',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Pencegahan Stunting',
            'kandungan_gizi' => 'Zat Besi Heme 8mg, Vitamin C 45mg',
            'saran_penggunaan' => 'Cocok untuk ibu hamil dengan Hb rendah / anemia.',
            'deskripsi_manfaat' => 'Meningkatkan kadar hemoglobin secara optimal.',
            'created_by' => $this->admin->id,
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Yoghurt Stroberi & Chia',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Zat Gizi',
            'kandungan_gizi' => 'Kalsium 250mg, Probiotik, Serat',
            'saran_penggunaan' => 'Membantu meredakan sembelit selama kehamilan.',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->ibu)->get(route('rekomendasi-makanan.index'));

        $response->assertStatus(200);
        $response->assertSee('9.2 g/dL');
        $response->assertSee('Hb Rendah (Anemia Sedang)');
        $response->assertSee('Zat Besi Heme, Vitamin C, Asam Folat &amp; Protein Hewani', false);
        $response->assertSee('Sup Daging Sapi &amp; Tomat Kaya Zat Besi', false);
        $response->assertDontSee('Yoghurt Stroberi &amp; Chia', false);
    }

    public function test_risiko_kek_dan_hipertensi_menampilkan_anjuran_yang_sesuai_dari_admin(): void
    {
        PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilan->id,
            'user_id' => $this->ibu->id,
            'nakes_id' => $this->admin->id,
            'tgl_periksa' => Carbon::now()->subDay()->format('Y-m-d'),
            'jam_periksa' => '08:30',
            'usia_gestasi_minggu' => 28,
            'trimester' => 3,
            'berat_badan' => 54.0,
            'tekanan_darah' => '145/95',
            'sistol' => 145,
            'diastol' => 95,
            'lila' => 22.0,
            'hb' => 11.8,
            'status_kek' => 'risiko_kek',
            'status_anemia' => 'normal',
            'status_tekanan_darah' => 'hipertensi',
            'kesimpulan_risiko' => 'Risiko KEK, Hipertensi',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Pepes Ikan Mas Kukus Rendah Natrium',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Makanan Bergizi',
            'kandungan_gizi' => 'Protein 19g, Kalium, Kalsium, Bebas Kolesterol',
            'saran_penggunaan' => 'Metode kukus baik untuk menjaga tekanan darah dan cegah preeklampsia.',
            'created_by' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->ibu)->get(route('rekomendasi-makanan.index'));

        $response->assertStatus(200);
        $response->assertSee('LiLA Rendah (Risiko KEK)');
        $response->assertSee('Tekanan Darah Tinggi (Hipertensi)');
        $response->assertSee('Pepes Ikan Mas Kukus Rendah Natrium');
    }

    public function test_isi_rekomendasi_sinkron_dengan_perubahan_informasi_nutrisi_admin(): void
    {
        PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilan->id,
            'user_id' => $this->ibu->id,
            'nakes_id' => $this->admin->id,
            'tgl_periksa' => Carbon::now()->format('Y-m-d'),
            'usia_gestasi_minggu' => 20,
            'trimester' => 2,
            'berat_badan' => 60.0,
            'tekanan_darah' => '115/75',
            'sistol' => 115,
            'diastol' => 75,
            'lila' => 25.0,
            'hb' => 9.8,
            'status_kek' => 'normal',
            'status_anemia' => 'anemia_sedang',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko' => 'Anemia Sedang',
        ]);

        // Admin menambahkan menu zat besi baru lewat endpoint admin
        $this->actingAs($this->admin)->post(route('admin.informasi-nutrisi.store'), [
            'nama_bahan_menu' => 'Tumis Hati Ayam & Bayam Hijau',
            'kandungan_gizi' => 'Zat Besi Heme 11mg, Asam Folat, Protein',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Zat Gizi',
            'saran_penggunaan' => 'Konsumsi untuk menaikkan Hb ibu hamil yang mengalami anemia.',
            'deskripsi_manfaat' => 'Sumber zat besi tinggi yang mudah diserap.',
        ])->assertRedirect(route('admin.informasi-nutrisi.index'));

        $response = $this->actingAs($this->ibu)->get(route('rekomendasi-makanan.index'));

        $response->assertStatus(200);
        $response->assertSee('Tumis Hati Ayam &amp; Bayam Hijau', false);
    }

    public function test_filter_kondisi_dan_pencarian_pada_rekomendasi_pemeriksaan(): void
    {
        PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilan->id,
            'user_id' => $this->ibu->id,
            'nakes_id' => $this->admin->id,
            'tgl_periksa' => Carbon::now()->format('Y-m-d'),
            'usia_gestasi_minggu' => 24,
            'trimester' => 2,
            'berat_badan' => 55.0,
            'tekanan_darah' => '135/85',
            'sistol' => 135,
            'diastol' => 85,
            'lila' => 24.5,
            'hb' => 9.5,
            'status_kek' => 'normal',
            'status_anemia' => 'anemia_sedang',
            'status_tekanan_darah' => 'pra_hipertensi',
            'kesimpulan_risiko' => 'Anemia Sedang, Pra-Hipertensi',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Steak Daging Sapi & Jus Tomat',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Pencegahan Stunting',
            'kandungan_gizi' => 'Zat Besi Heme, Vitamin C',
            'saran_penggunaan' => 'Untuk anemia Hb rendah.',
        ]);

        InformasiNutrisi::create([
            'nama_bahan_menu' => 'Ikan Kukus Bumbu Kuning',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Makanan Bergizi',
            'kandungan_gizi' => 'Kalium, Bebas Kolesterol',
            'saran_penggunaan' => 'Menjaga tekanan darah dan cegah preeklampsia.',
        ]);

        $response = $this->actingAs($this->ibu)->get(route('rekomendasi-makanan.index', [
            'kondisi' => 'hb_rendah',
            'q' => 'Tomat',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Steak Daging Sapi &amp; Jus Tomat', false);
        $response->assertDontSee('Ikan Kukus Bumbu Kuning');
    }
}
