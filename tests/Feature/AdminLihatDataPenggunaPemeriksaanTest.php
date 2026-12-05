<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\Pasangan;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLihatDataPenggunaPemeriksaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $nakes;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nakes = User::factory()->create([
            'name' => 'dr. Siti Nurhaliza, Sp.A',
            'email' => 'nakes@puskesmas.go.id',
            'role' => 'nakes',
            'status' => 'active',
            'faskes_name' => 'Puskesmas Gambir',
        ]);
    }

    protected function buatPasienLengkap(): array
    {
        $pasien = User::factory()->create([
            'name' => 'Ny. Aisyah Putri',
            'email' => 'aisyah.putri@email.com',
            'role' => 'user',
            'status' => 'active',
            'nik' => '3171045203940002',
            'no_kia' => 'KIA-2026-00088',
            'tanggal_lahir' => '1994-03-12',
            'golongan_darah' => 'O+',
            'no_telepon' => '081234567890',
            'alamat' => 'Jl. Merdeka Selatan No. 15',
            'kota' => 'Jakarta Pusat',
            'kecamatan' => 'Gambir',
            'kelurahan' => 'Gambir',
        ]);

        $pasangan = Pasangan::create([
            'user_id' => $pasien->id,
            'nama' => 'Tn. Budi Santoso',
            'nama_lengkap' => 'Tn. Budi Santoso',
            'nik' => '3171041201900001',
            'no_telepon' => '081298765432',
            'pekerjaan' => 'Karyawan Swasta',
        ]);

        $kehamilan = Kehamilan::create([
            'user_id' => $pasien->id,
            'pasangan_id' => $pasangan->id,
            'kehamilan_ke' => 2,
            'hpht' => now()->subWeeks(24)->toDateString(),
            'hpl' => now()->addWeeks(16)->toDateString(),
            'status' => 'berlangsung',
            'gravida' => 'G2P1A0',
            'berat_badan_pra_hamil' => 54.0,
            'lila_pra_hamil' => 24.5,
        ]);

        $anc = PemeriksaanKehamilan::create([
            'kehamilan_id' => $kehamilan->id,
            'user_id' => $pasien->id,
            'nakes_id' => $this->nakes->id,
            'tgl_periksa' => now()->subDays(3)->toDateString(),
            'jam_periksa' => '09:30',
            'usia_gestasi_minggu' => 24,
            'trimester' => 2,
            'berat_badan' => 60.5,
            'perubahan_bb' => 1.5,
            'tekanan_darah' => '115/75',
            'sistol' => 115,
            'diastol' => 75,
            'lila' => 24.8,
            'hb' => 11.8,
            'tfu' => 24.0,
            'djj' => 144,
            'status_kek' => 'normal',
            'status_anemia' => 'normal',
            'status_tekanan_darah' => 'normal',
            'kesimpulan_risiko' => 'Normal',
            'catatan_klinis' => 'Kondisi ibu dan janin baik, lanjutkan TTD rutin.',
            'tgl_kontrol_berikutnya' => now()->addWeeks(4)->toDateString(),
        ]);

        $anak = Anak::create([
            'user_id' => $pasien->id,
            'nama' => 'An. Rafiq Santoso',
            'nik' => '3171042005230007',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => now()->subMonths(18)->toDateString(),
            'anak_ke' => 1,
            'berat_lahir' => 3.2,
            'panjang_lahir' => 49.5,
            'golongan_darah' => 'O',
        ]);

        $pengukuran = RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => now()->subDays(5)->toDateString(),
            'usia_bulan' => 18,
            'berat_badan' => 11.2,
            'tinggi_badan' => 82.0,
            'lingkar_kepala' => 47.0,
            'lingkar_lengan_atas' => 15.2,
            'z_score_bb_u' => '0.2 (Normal)',
            'z_score_tb_u' => '0.1 (Normal)',
            'z_score_bb_tb' => '0.2',
            'status_pertumbuhan' => 'Gizi Baik (Normal)',
            'status_type' => 'normal',
            'catatan_klinis' => 'Pertumbuhan balita sesuai kurva KMS.',
            'nama_nakes' => $this->nakes->name,
            'faskes_pemeriksa' => 'Puskesmas Gambir',
        ]);

        return compact('pasien', 'pasangan', 'kehamilan', 'anc', 'anak', 'pengukuran');
    }

    public function test_nakes_dapat_melihat_halaman_detail_data_pengguna_untuk_pemeriksaan(): void
    {
        $data = $this->buatPasienLengkap();
        $pasien = $data['pasien'];
        $kehamilan = $data['kehamilan'];
        $anak = $data['anak'];

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.show', $pasien->id));

        $response->assertStatus(200);
        // Identitas pasien
        $response->assertSee('Ny. Aisyah Putri');
        $response->assertSee('3171045203940002');
        $response->assertSee('KIA-2026-00088');
        $response->assertSee('081234567890');
        $response->assertSee('Jl. Merdeka Selatan No. 15');

        // Data pasangan
        $response->assertSee('Tn. Budi Santoso');
        $response->assertSee('3171041201900001');

        // Data kehamilan & riwayat ANC
        $response->assertSee('G2P1A0');
        $response->assertSee('115/75 mmHg');
        $response->assertSee('24.8 cm');
        $response->assertSee('11.8 g/dL');
        $response->assertSee('Kondisi ibu dan janin baik, lanjutkan TTD rutin.');

        // Data anak & pengukuran antropometri
        $response->assertSee('An. Rafiq Santoso');
        $response->assertSee('11.2 kg');
        $response->assertSee('82.0 cm');
        $response->assertSee('Pertumbuhan balita sesuai kurva KMS.');

        // Tautan langsung ke pemeriksaan kehamilan & pengukuran balita
        $response->assertSee(route('admin.pemeriksaan.index', ['kehamilan_id' => $kehamilan->id, 'open_modal' => 1]));
        $response->assertSee(route('admin.pengukuran.index', ['anak_id' => $anak->id, 'open_modal' => 1]));
    }

    public function test_pengguna_biasa_dan_guest_tidak_dapat_mengakses_detail_pemeriksaan_pengguna(): void
    {
        $data = $this->buatPasienLengkap();
        $pasien = $data['pasien'];

        $guestResponse = $this->get(route('admin.pengguna.show', $pasien->id));
        $guestResponse->assertRedirect();

        $regularUser = User::factory()->create([
            'name' => 'Pengguna Biasa',
            'email' => 'biasa@gmail.com',
            'role' => 'user',
        ]);

        $userResponse = $this->actingAs($regularUser)->get(route('admin.pengguna.show', $pasien->id));
        $userResponse->assertRedirect();
    }

    public function test_detail_pengguna_bukan_pasien_mengembalikan_404(): void
    {
        $otherAdmin = User::factory()->create([
            'name' => 'Admin Lain',
            'email' => 'admin.lain@puskesmas.go.id',
            'role' => 'admin',
        ]);

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.show', $otherAdmin->id));
        $response->assertStatus(404);
    }

    public function test_halaman_detail_tetap_aman_jika_pengguna_belum_punya_kehamilan_dan_anak(): void
    {
        $pasienBaru = User::factory()->create([
            'name' => 'Ny. Maya Sari',
            'email' => 'maya.sari@email.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.show', $pasienBaru->id));

        $response->assertStatus(200);
        $response->assertSee('Ny. Maya Sari');
        $response->assertSee('Belum ada data pasangan yang tercatat oleh pengguna.');
        $response->assertSee('Tidak ada data kehamilan aktif untuk pengguna ini.');
        $response->assertSee('Belum ada data anak atau balita yang terdaftar pada akun pengguna ini.');
    }

    public function test_endpoint_json_detail_pengguna_menyertakan_data_pemeriksaan_lengkap(): void
    {
        $data = $this->buatPasienLengkap();
        $pasien = $data['pasien'];
        $kehamilan = $data['kehamilan'];

        $response = $this->actingAs($this->nakes)->getJson(route('admin.pengguna.show', $pasien->id));

        $response->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.id', $pasien->id)
            ->assertJsonPath('data.kehamilan_aktif.id', $kehamilan->id)
            ->assertJsonPath('data.kehamilan_aktif.gravida', 'G2P1A0')
            ->assertJsonPath('data.kehamilan_aktif.bb_terakhir', '60.5 kg')
            ->assertJsonPath('data.kehamilan_aktif.tekanan_darah_terakhir', '115/75 mmHg')
            ->assertJsonPath('data.kehamilan_aktif.lila_terakhir', '24.8 cm')
            ->assertJsonPath('data.kehamilan_aktif.hb_terakhir', '11.8 g/dL')
            ->assertJsonPath('data.total_anc_count', 1)
            ->assertJsonPath('data.total_pengukuran_count', 1)
            ->assertJsonPath('data.anaks.0.riwayat_count', 1);
    }

    public function test_halaman_daftar_pengguna_memiliki_tautan_ke_halaman_data_pemeriksaan(): void
    {
        $data = $this->buatPasienLengkap();
        $pasien = $data['pasien'];

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.index'));

        $response->assertStatus(200);
        $response->assertSee(route('admin.pengguna.show', $pasien->id), false);
        $response->assertSee('Pemeriksaan');
    }

    public function test_filter_pemeriksaan_kehamilan_dan_pengukuran_anak_berdasarkan_pengguna(): void
    {
        $data = $this->buatPasienLengkap();
        $pasien = $data['pasien'];
        $kehamilan = $data['kehamilan'];

        $ancResponse = $this->actingAs($this->nakes)->get(route('admin.pemeriksaan.index', [
            'kehamilan_id' => $kehamilan->id,
        ]));
        $ancResponse->assertStatus(200);
        $ancResponse->assertSee('Ny. Aisyah Putri');
        $ancResponse->assertSee(route('admin.pengguna.show', $pasien->id), false);

        $anakResponse = $this->actingAs($this->nakes)->get(route('admin.pengukuran.index', [
            'user_id' => $pasien->id,
        ]));
        $anakResponse->assertStatus(200);
        $anakResponse->assertSee('An. Rafiq Santoso');
        $anakResponse->assertSee(route('admin.pengguna.show', $pasien->id), false);
    }
}
