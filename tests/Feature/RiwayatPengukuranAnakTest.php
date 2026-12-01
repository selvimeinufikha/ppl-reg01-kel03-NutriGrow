<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RiwayatPengukuranAnakTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;
    private User $orangTuaLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orangTua = User::factory()->create([
            'name' => 'Ibu Rina Kartika',
            'email' => 'rina@nutrigrow.id',
            'role' => 'user',
        ]);

        $this->orangTuaLain = User::factory()->create([
            'name' => 'Ibu Dewi Lestari',
            'email' => 'dewi@nutrigrow.id',
            'role' => 'user',
        ]);
    }

    /**
     * Technical Task 1, 2, 3, 4 & AC 1:
     * Orang tua balita dapat memilih anak dan melihat riwayat pengukurannya
     * (berat badan, tinggi/panjang badan, lingkar kepala, dan status gizi).
     */
    public function test_orang_tua_dapat_melihat_riwayat_pengukuran_anak_beserta_antropometri_dan_status_gizi(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Zidan Pratama',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-01-10',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-07-10',
            'usia_bulan' => 18,
            'berat_badan' => 10.9,
            'tinggi_badan' => 82.3,
            'lingkar_kepala' => 47.4,
            'lingkar_lengan_atas' => 15.1,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
            'catatan_klinis' => 'Anak aktif dan sehat sesuai kurva WHO.',
            'nama_nakes' => 'Bdn. Sinta Dewi',
            'faskes_pemeriksa' => 'Posyandu Melati 1',
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anak->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Zidan Pratama');
        $response->assertSee('10.9 kg');
        $response->assertSee('82.3 cm');
        $response->assertSee('47.4 cm');
        $response->assertSee('Pertumbuhan Baik &amp; Normal', false);
        $response->assertDontSee('Data riwayat pengukuran belum tersedia');
    }

    /**
     * User Story: Orang tua dapat memilih anak ketika memiliki lebih dari satu anak.
     */
    public function test_orang_tua_dapat_memilih_anak_untuk_melihat_riwayat_masing_masing(): void
    {
        $anak1 = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Nadia Putri',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2023-06-01',
        ]);

        $anak2 = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Raka Wijaya',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2025-02-01',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anak1->id,
            'tanggal_pemeriksaan' => '2025-10-01',
            'usia_bulan' => 28,
            'berat_badan' => 12.5,
            'tinggi_badan' => 89.9,
            'lingkar_kepala' => 48.0,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
            'nama_nakes' => 'Bdn. Sinta',
            'faskes_pemeriksa' => 'Posyandu Mawar',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anak2->id,
            'tanggal_pemeriksaan' => '2025-10-15',
            'usia_bulan' => 8,
            'berat_badan' => 8.6,
            'tinggi_badan' => 70.6,
            'lingkar_kepala' => 44.2,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
            'nama_nakes' => 'Bdn. Sinta',
            'faskes_pemeriksa' => 'Posyandu Mawar',
        ]);

        $responseAnak1 = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', ['anak_id' => $anak1->id]));
        $responseAnak1->assertStatus(200);
        $responseAnak1->assertSee('12.5 kg');
        $responseAnak1->assertSee('89.9 cm');
        $responseAnak1->assertSee('48.0 cm');
        $responseAnak1->assertDontSee('44.2 cm');

        $responseAnak2 = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', ['anak_id' => $anak2->id]));
        $responseAnak2->assertStatus(200);
        $responseAnak2->assertSee('8.6 kg');
        $responseAnak2->assertSee('70.6 cm');
        $responseAnak2->assertSee('44.2 cm');
        $responseAnak2->assertDontSee('48.0 cm');
    }

    /**
     * Technical Task 5: Riwayat diurutkan berdasarkan tanggal pengukuran (terbaru -> terlama & terlama -> terbaru).
     */
    public function test_riwayat_pengukuran_diurutkan_berdasarkan_tanggal_pengukuran(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Bima Sakti',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-01-01',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-01-15',
            'usia_bulan' => 12,
            'berat_badan' => 9.6,
            'tinggi_badan' => 75.7,
            'lingkar_kepala' => 46.1,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-07-15',
            'usia_bulan' => 18,
            'berat_badan' => 10.9,
            'tinggi_badan' => 82.3,
            'lingkar_kepala' => 47.4,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        // Default desc: terbaru (2025-07-15) muncul lebih dulu di daftar daripada terlama (2025-01-15)
        $descResponse = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', ['anak_id' => $anak->id]));
        $descResponse->assertStatus(200);
        $descRecords = $descResponse->viewData('catatanPemantauan');
        $this->assertSame(['2025-07-15', '2025-01-15'], array_column($descRecords, 'raw_date'));

        // Sort asc: terlama (2025-01-15) muncul lebih dulu
        $ascResponse = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anak->id,
            'sort' => 'asc',
        ]));
        $ascResponse->assertStatus(200);
        $ascRecords = $ascResponse->viewData('catatanPemantauan');
        $this->assertSame(['2025-01-15', '2025-07-15'], array_column($ascRecords, 'raw_date'));
    }

    /**
     * Acceptance Criteria 2:
     * Jika anak belum memiliki riwayat pengukuran, tampil pesan bahwa data belum tersedia.
     */
    public function test_tampil_pesan_data_belum_tersedia_jika_anak_belum_memiliki_pengukuran(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Salsa Aulia',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2025-03-01',
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anak->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Salsa Aulia');
        $response->assertSee('Data riwayat pengukuran belum tersedia');
        $this->assertEmpty($response->viewData('catatanPemantauan'));
    }

    /**
     * Acceptance Criteria 2:
     * Jika orang tua belum memiliki data anak, tampil pesan bahwa data belum tersedia.
     */
    public function test_tampil_pesan_data_belum_tersedia_jika_belum_ada_data_anak(): void
    {
        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index'));

        $response->assertStatus(200);
        $response->assertSee('Data anak dan riwayat pengukuran belum tersedia');
        $this->assertEmpty($response->viewData('anakList'));
        $this->assertEmpty($response->viewData('catatanPemantauan'));
    }

    /**
     * Keamanan: Orang tua tidak dapat melihat riwayat anak milik orang tua lain.
     */
    public function test_orang_tua_tidak_dapat_mengakses_riwayat_anak_orang_lain(): void
    {
        $anakMilikSendiri = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Anak Sendiri',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2024-05-01',
        ]);

        $anakOrangLain = Anak::create([
            'user_id' => $this->orangTuaLain->id,
            'nama' => 'Anak Rahasia Orang Lain',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-02-01',
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anakOrangLain->id,
            'tanggal_pemeriksaan' => '2025-08-01',
            'usia_bulan' => 18,
            'berat_badan' => 11.2,
            'tinggi_badan' => 83.0,
            'lingkar_kepala' => 47.9,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('tumbuh-kembang.index', [
            'anak_id' => $anakOrangLain->id,
        ]));

        $response->assertStatus(200);
        $response->assertSee('Anak Sendiri');
        $response->assertDontSee('Anak Rahasia Orang Lain');
        $response->assertDontSee('47.9 cm');
    }
}

