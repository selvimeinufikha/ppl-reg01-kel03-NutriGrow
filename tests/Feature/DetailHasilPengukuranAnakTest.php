<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DetailHasilPengukuranAnakTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTuaA;
    private User $orangTuaB;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orangTuaA = User::factory()->create([
            'name' => 'Ibu Sari',
            'email' => 'sari@nutrigrow.id',
            'role' => 'user',
        ]);

        $this->orangTuaB = User::factory()->create([
            'name' => 'Ibu Putri',
            'email' => 'putri@nutrigrow.id',
            'role' => 'user',
        ]);
    }

    /**
     * AC 1 & Technical Task 1, 2, 3, 4:
     * Detail memuat tanggal, umur saat ukur, hasil pengukuran, dan status gizi.
     */
    public function test_orang_tua_dapat_melihat_detail_hasil_pengukuran_anak_sendiri(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTuaA->id,
            'nama' => 'Alif Pratama',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-01-10',
        ]);

        $riwayat = RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-07-10',
            'usia_bulan' => 18,
            'berat_badan' => 10.9,
            'tinggi_badan' => 82.3,
            'lingkar_kepala' => 47.4,
            'lingkar_lengan_atas' => 15.1,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
            'catatan_klinis' => 'Pertumbuhan optimal dan motorik aktif.',
            'nama_nakes' => 'Bdn. Lestari',
            'faskes_pemeriksa' => 'Posyandu Anggrek 2',
            'kpsp_status' => 'Sesuai Umur',
            'imunisasi' => 'DPT Booster',
            'vitamin_a' => 'Kapsul Biru',
            'obat_cacing' => 'Diberikan',
        ]);

        $response = $this->actingAs($this->orangTuaA)
            ->get(route('tumbuh-kembang.show', $riwayat->id));

        $response->assertStatus(200);
        $response->assertSee('Detail Pengukuran — Alif Pratama');
        $response->assertSee('10 Juli 2025');
        $response->assertSee('1 Tahun 6 Bulan (18 Bulan)');
        $response->assertSee('10.9 kg');
        $response->assertSee('82.3 cm');
        $response->assertSee('47.4 cm');
        $response->assertSee('15.1 cm');
        $response->assertSee('Pertumbuhan Baik &amp; Normal', false);
        $response->assertSee('Bdn. Lestari');
        $response->assertSee('Posyandu Anggrek 2');
        $response->assertSee('Pertumbuhan optimal dan motorik aktif.');
    }

    /**
     * Technical Task 4: Status gizi dihitung berdasarkan data pengukuran sesuai Permenkes No. 2/2020.
     */
    public function test_status_gizi_pada_halaman_detail_dihitung_sesuai_permenkes(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTuaA->id,
            'nama' => 'Dika Ramadhan',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-01-01',
        ]);

        // Usia 12 bulan laki-laki: BB 7.4 kg (< -2 SD) & TB 69.5 cm (< -2 SD)
        $riwayat = RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-01-01',
            'usia_bulan' => 12,
            'berat_badan' => 7.4,
            'tinggi_badan' => 69.5,
            'lingkar_kepala' => 44.5,
            'status_pertumbuhan' => 'Perlu Pantauan',
            'status_type' => 'warning',
        ]);

        $response = $this->actingAs($this->orangTuaA)
            ->get(route('tumbuh-kembang.show', $riwayat->id));

        $response->assertStatus(200);
        $response->assertSee('Gizi Kurang &amp; Stunting — Perlu Pantauan Intensif', false);
        $response->assertSee('Gizi Kurang (BB/U -3 s/d -2 SD)');
        $response->assertSee('Pendek / Stunting (TB/U -3 s/d -2 SD)');
    }

    /**
     * AC 2 & Technical Task 5:
     * Orang tua tidak boleh membuka detail pengukuran milik anak akun lain.
     */
    public function test_orang_tua_tidak_dapat_membuka_detail_pengukuran_anak_orang_lain(): void
    {
        $anakOrangLain = Anak::create([
            'user_id' => $this->orangTuaB->id,
            'nama' => 'Anak Akun Lain',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2024-02-01',
        ]);

        $riwayatOrangLain = RiwayatTumbuhKembang::create([
            'anak_id' => $anakOrangLain->id,
            'tanggal_pemeriksaan' => '2025-06-01',
            'usia_bulan' => 16,
            'berat_badan' => 9.8,
            'tinggi_badan' => 78.6,
            'lingkar_kepala' => 46.2,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
        ]);

        $response = $this->actingAs($this->orangTuaA)
            ->get(route('tumbuh-kembang.show', $riwayatOrangLain->id));

        $response->assertStatus(403);
        $response->assertDontSee('Anak Akun Lain');
    }

    /**
     * Keamanan: Pengguna yang belum login diarahkan ke login.
     */
    public function test_pengguna_belum_login_tidak_dapat_mengakses_detail_pengukuran(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTuaA->id,
            'nama' => 'Kania',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2024-03-01',
        ]);

        $riwayat = RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-03-01',
            'usia_bulan' => 12,
            'berat_badan' => 8.9,
            'tinggi_badan' => 74.0,
        ]);

        $response = $this->get(route('tumbuh-kembang.show', $riwayat->id));
        $response->assertRedirect(route('login'));
    }

    /**
     * ID pengukuran yang tidak ada mengembalikan 404.
     */
    public function test_id_pengukuran_tidak_ditemukan_mengembalikan_404(): void
    {
        $response = $this->actingAs($this->orangTuaA)
            ->get(route('tumbuh-kembang.show', 99999));

        $response->assertStatus(404);
    }

    /**
     * Halaman daftar riwayat menampilkan tautan ke halaman detail berdasarkan ID.
     */
    public function test_halaman_daftar_riwayat_memiliki_tautan_ke_halaman_detail(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTuaA->id,
            'nama' => 'Rafa',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2024-04-01',
        ]);

        $riwayat = RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => '2025-04-01',
            'usia_bulan' => 12,
            'berat_badan' => 9.6,
            'tinggi_badan' => 75.7,
            'lingkar_kepala' => 46.0,
        ]);

        $response = $this->actingAs($this->orangTuaA)
            ->get(route('tumbuh-kembang.index', ['anak_id' => $anak->id]));

        $response->assertStatus(200);
        $response->assertSee(route('tumbuh-kembang.show', $riwayat->id), false);
    }
}
