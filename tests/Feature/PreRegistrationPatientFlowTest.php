<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class PreRegistrationPatientFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_menambah_pengguna_tanpa_daftar_mencatat_pemeriksaan_lalu_diklaim_saat_register_via_nik(): void
    {
        $nakes = User::factory()->create([
            'name' => 'Bidan Mei',
            'role' => 'nakes',
            'status' => 'active',
            'faskes_name' => 'Posyandu Melati',
        ]);

        // 1. Nakes menambah pasien yang belum punya akun & belum punya email, beserta kehamilan & anak awal
        $storeResp = $this->actingAs($nakes)->post(route('admin.pengguna.store'), [
            'name' => 'Ibu Rina Wati',
            'nik' => '3201015505950001',
            'no_telepon' => '081299998888',
            'alamat' => 'Jl. Melati No. 5',
            'tambah_kehamilan' => '1',
            'gravida' => 'G1P0A0',
            'hpht' => Carbon::now()->subWeeks(20)->format('Y-m-d'),
            'tambah_anak' => '1',
            'anak_nama' => 'Adik Bagas',
            'anak_jenis_kelamin' => 'Laki-laki',
            'anak_tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
        ]);

        $storeResp->assertRedirect(route('admin.pengguna.index'));

        $patient = User::where('nik', '3201015505950001')->first();
        $this->assertNotNull($patient);
        $this->assertFalse($patient->is_registered);
        $this->assertNull($patient->email);
        $this->assertNull($patient->password);

        // Status belum daftar tampil pada halaman daftar & detail admin
        $this->actingAs($nakes)
            ->get(route('admin.pengguna.index'))
            ->assertOk()
            ->assertSee('Ibu Rina Wati')
            ->assertSee('Belum Daftar Aplikasi');

        $kehamilan = Kehamilan::where('user_id', $patient->id)->first();
        $anak = Anak::where('user_id', $patient->id)->first();
        $this->assertNotNull($kehamilan);
        $this->assertNotNull($anak);

        // 2. Nakes mencatat pemeriksaan ANC & pengukuran anak SEBELUM Ibu Rina mendaftar di aplikasi
        $ancResp = $this->actingAs($nakes)->post(route('admin.pemeriksaan.store'), [
            'kehamilan_id' => $kehamilan->id,
            'tgl_periksa' => Carbon::today()->format('Y-m-d'),
            'usia_gestasi_minggu' => 20,
            'berat_badan' => 60.5,
            'tekanan_darah' => '118/76',
            'lila' => 24.5,
            'hb' => 12.1,
            'tfu' => 20.0,
            'djj' => 144,
            'catatan_klinis' => 'Pemeriksaan pra-daftar kondisi ibu dan janin sehat.',
            'tgl_kontrol_berikutnya' => Carbon::today()->addDays(14)->format('Y-m-d'),
        ]);
        $ancResp->assertRedirect(route('admin.pemeriksaan.index'));

        $ukurResp = $this->actingAs($nakes)->post(route('admin.pengukuran.store'), [
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => Carbon::today()->format('Y-m-d'),
            'berat_badan' => 11.0,
            'tinggi_badan' => 81.5,
            'lingkar_kepala' => 46.5,
            'catatan_klinis' => 'Pengukuran anak sebelum ibu daftar.',
        ]);
        $ukurResp->assertRedirect(route('admin.pengukuran.index'));

        $this->assertDatabaseHas('pemeriksaan_kehamilans', [
            'user_id' => $patient->id,
            'kehamilan_id' => $kehamilan->id,
            'catatan_klinis' => 'Pemeriksaan pra-daftar kondisi ibu dan janin sehat.',
        ]);
        $this->assertDatabaseHas('riwayat_tumbuh_kembang', [
            'anak_id' => $anak->id,
            'catatan_klinis' => 'Pengukuran anak sebelum ibu daftar.',
        ]);

        // Detail pengguna di admin sudah menampilkan semua riwayat pemeriksaan meski belum daftar
        $this->actingAs($nakes)
            ->get(route('admin.pengguna.show', $patient->id))
            ->assertOk()
            ->assertSee('Pemeriksaan pra-daftar kondisi ibu dan janin sehat.')
            ->assertSee('Adik Bagas')
            ->assertSee('Pengukuran anak sebelum ibu daftar.');

        // 3. Ibu Rina akhirnya mendaftar akun di /register menggunakan NIK tersebut
        auth()->logout();
        $regResp = $this->post(route('register.submit'), [
            'name' => 'Ibu Rina Wati',
            'email' => 'rina.wati@gmail.com',
            'nik' => '3201015505950001',
            'password' => 'password123',
            'password_confirmation' => 'password123',
            'terms' => '1',
        ]);

        $regResp->assertRedirect(route('dashboard.pengguna'));
        $this->assertAuthenticated();

        $claimedUser = User::find($patient->id);
        $this->assertTrue($claimedUser->is_registered);
        $this->assertSame('rina.wati@gmail.com', $claimedUser->email);
        $this->assertTrue(Hash::check('password123', $claimedUser->password));
        $this->assertSame(1, User::where('nik', '3201015505950001')->count());

        // 4. Setelah daftar & masuk, riwayat pemeriksaan kehamilan dan tumbuh kembang anak langsung tampil!
        $this->actingAs($claimedUser)
            ->get(route('dashboard.pengguna'))
            ->assertOk()
            ->assertSee('118/76')
            ->assertSee('Pemeriksaan pra-daftar kondisi ibu dan janin sehat.');

        $this->actingAs($claimedUser)
            ->get(route('pemeriksaan-kehamilan.index'))
            ->assertOk()
            ->assertSee('60.5 kg')
            ->assertSee('118/76 mmHg');

        $pemeriksaan = PemeriksaanKehamilan::where('user_id', $claimedUser->id)->first();
        $this->actingAs($claimedUser)
            ->get(route('pemeriksaan-kehamilan.show', $pemeriksaan->id))
            ->assertOk()
            ->assertSee('Pemeriksaan pra-daftar kondisi ibu dan janin sehat.');

        $this->actingAs($claimedUser)
            ->get(route('tumbuh-kembang.index'))
            ->assertOk()
            ->assertSee('Adik Bagas')
            ->assertSee('11.0 kg');
    }

    public function test_pengguna_pra_daftar_dengan_email_dapat_mengklaim_saat_register_tanpa_nik(): void
    {
        $nakes = User::factory()->create(['role' => 'admin', 'status' => 'active']);

        $this->actingAs($nakes)->post(route('admin.pengguna.store'), [
            'name' => 'Ibu Sari Dewi',
            'email' => 'sari.dewi@gmail.com',
            'tambah_kehamilan' => '1',
            'hpht' => Carbon::now()->subWeeks(16)->format('Y-m-d'),
        ])->assertRedirect(route('admin.pengguna.index'));

        $patient = User::where('email', 'sari.dewi@gmail.com')->first();
        $this->assertNotNull($patient);
        $this->assertFalse($patient->is_registered);

        // Login ditolak sebelum daftar
        auth()->logout();
        $this->post(route('login.submit'), [
            'email' => 'sari.dewi@gmail.com',
            'password' => 'apapun123',
        ])->assertSessionHasErrors('login_error');

        // AJAX checkEmail tetap mengizinkan email pra-daftar dipakai saat register
        $this->getJson(route('api.check-email', ['email' => 'sari.dewi@gmail.com']))
            ->assertOk()
            ->assertJsonPath('available', true)
            ->assertJsonPath('exists', false);

        // Daftar dengan email yang sama
        $this->post(route('register.submit'), [
            'name' => 'Ibu Sari Dewi',
            'email' => 'sari.dewi@gmail.com',
            'password' => 'aman12345',
            'password_confirmation' => 'aman12345',
            'terms' => '1',
        ])->assertRedirect(route('dashboard.pengguna'));

        $claimed = User::find($patient->id);
        $this->assertTrue($claimed->is_registered);
        $this->assertEquals(1, User::where('email', 'sari.dewi@gmail.com')->count());
        $this->assertEquals(1, Kehamilan::where('user_id', $claimed->id)->count());
    }
}
