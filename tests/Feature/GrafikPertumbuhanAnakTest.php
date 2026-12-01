<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GrafikPertumbuhanAnakTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orangTua = User::factory()->create([
            'name' => 'Ibu Maya Sari',
            'email' => 'maya@nutrigrow.id',
            'role' => 'user',
        ]);
    }

    /**
     * AC 1 & Technical Task 1, 2, 4:
     * Grafik menampilkan data pertumbuhan anak yang dihubungkan dengan pita kurva standar WHO
     * (Median, -2 SD, -3 SD, +2 SD) dan selalu tersusun kronologis.
     */
    public function test_grafik_menghubungkan_data_pengukuran_anak_dengan_kurva_standar_who(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Fajar Ramadhan',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-01-01',
        ]);

        // Input tidak berurutan waktunya agar teruji pengurutan kronologis pada grafik
        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-07-01', // usia 18 bulan
            'usia_bulan' => 18,
            'berat_badan' => 10.9,
            'tinggi_badan' => 82.3,
            'lingkar_kepala' => 47.4,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-01-01', // usia 12 bulan
            'usia_bulan' => 12,
            'berat_badan' => 9.6,
            'tinggi_badan' => 75.7,
            'lingkar_kepala' => 46.1,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anak->id,
        ]));

        $response->assertStatus(200);

        $grafik = $response->viewData('grafikPertumbuhan');

        // Urutan kronologis (12 Bln -> 18 Bln)
        $this->assertSame(['12 Bln', '18 Bln'], $grafik['labels']);
        $this->assertEquals([9.6, 10.9], $grafik['berat_badan']['anak']);
        $this->assertEquals([75.7, 82.3], $grafik['tinggi_badan']['anak']);

        // Kurva standar WHO Laki-laki usia 12 & 18 bulan (dari StatusGiziCalculator)
        $this->assertEquals([9.6, 10.9], $grafik['berat_badan']['who_median']);
        $this->assertEquals([7.8, 9.1], $grafik['berat_badan']['who_minus2sd']);
        $this->assertEquals([7.1, 8.1], $grafik['berat_badan']['who_minus3sd']);
        $this->assertEquals([12.0, 13.7], $grafik['berat_badan']['who_plus2sd']);

        $this->assertEquals([75.7, 82.3], $grafik['tinggi_badan']['who_median']);
        $this->assertEquals([71.0, 76.9], $grafik['tinggi_badan']['who_minus2sd']);
        $this->assertEquals([68.6, 74.0], $grafik['tinggi_badan']['who_minus3sd']);
        $this->assertEquals([80.5, 87.7], $grafik['tinggi_badan']['who_plus2sd']);
    }

    /**
     * Technical Task 2: Kurva standar WHO dibedakan berdasarkan jenis kelamin anak.
     */
    public function test_kurva_standar_who_menyesuaikan_jenis_kelamin_perempuan(): void
    {
        $anakPerempuan = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Kirana Putri',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2024-01-01',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anakPerempuan->id,
            'tanggal_pemeriksaan' => '2025-01-01', // usia 12 bulan
            'usia_bulan' => 12,
            'berat_badan' => 8.9,
            'tinggi_badan' => 74.0,
            'lingkar_kepala' => 45.0,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anakPerempuan->id,
        ]));

        $response->assertStatus(200);
        $grafik = $response->viewData('grafikPertumbuhan');

        // Median WHO Perempuan 12 bulan: BB 8.9 kg, TB 74.0 cm
        $this->assertEquals([8.9], $grafik['berat_badan']['who_median']);
        $this->assertEquals([74.0], $grafik['tinggi_badan']['who_median']);
    }

    /**
     * AC 2 & Technical Task 3, 5:
     * Grafik memakai warna, legenda, keterangan sumbu, dan status pertumbuhan yang jelas.
     */
    public function test_grafik_menampilkan_keterangan_sumbu_legenda_zona_warna_dan_status_pertumbuhan(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Bintang Permana',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-01-01',
        ]);

        // Nilai di bawah -2 SD agar memicu status Gizi Kurang / Perlu Pantauan
        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-01-01', // usia 12 bulan
            'usia_bulan' => 12,
            'berat_badan' => 7.4, // < 7.8 (-2 SD)
            'tinggi_badan' => 75.7, // normal
            'lingkar_kepala' => 45.8,
            'status_pertumbuhan' => 'Gizi Kurang (Wasting) — Perlu Pantauan',
            'status_type' => 'warning',
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anak->id,
        ]));

        $response->assertStatus(200);

        // Keterangan sumbu X & Y
        $response->assertSee('Usia Anak (Bulan)');
        $response->assertSee('Berat Badan (kg)');
        $response->assertSee('Tinggi/Panjang Badan (cm)');

        // Legenda kurva & zona warna
        $response->assertSee('Legenda Kurva &amp; Warna:', false);
        $response->assertSee('Median WHO (0 SD / Ideal)');
        $response->assertSee('Zona Normal (-2 SD s/d +2 SD)');
        $response->assertSee('Zona Perlu Pantauan (-3 SD s/d -2 SD)');
        $response->assertSee('Batas Kritis (-3 SD)');
        $response->assertSee('Batas Atas Normal (+2 SD)');

        // Status pertumbuhan & interpretasi
        $response->assertSee('Status Pertumbuhan:');
        $response->assertSee('Status BB/U:');
        $response->assertSee('Gizi Kurang');
        $response->assertSee('Status TB/U:');
        $response->assertSee('Interpretasi Pertumbuhan:');
        $response->assertSee('bg-amber-50');
    }

    /**
     * Kondisi kosong: Grafik tidak menampilkan kurva palsu jika belum ada pengukuran.
     */
    public function test_grafik_menampilkan_pesan_belum_tersedia_jika_belum_ada_pengukuran(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Bayi Baru',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2025-10-01',
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anak->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Grafik Pertumbuhan Belum Tersedia');
        $this->assertEmpty($response->viewData('grafikPertumbuhan')['labels']);
    }
}
