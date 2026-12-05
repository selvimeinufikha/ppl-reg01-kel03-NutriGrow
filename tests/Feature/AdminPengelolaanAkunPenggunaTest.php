<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminPengelolaanAkunPenggunaTest extends TestCase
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

    /**
     * Test 1: Daftar akun pengguna awalnya kosong tanpa data dummy dan menampilkan pesan kosong.
     */
    public function test_daftar_pengguna_awal_kosong_tanpa_data_dummy(): void
    {
        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.index'));

        $response->assertStatus(200);
        $response->assertSee('Data Pengguna');
        $response->assertSee('Belum ada akun pengguna terdaftar');
        $response->assertSee('Menampilkan <strong class="text-slate-800">0</strong>', false);
    }

    /**
     * Test 2: Pengguna biasa (role: user) tidak diizinkan mengakses portal admin pengelolaan akun pengguna.
     */
    public function test_pengguna_biasa_tidak_dapat_mengakses_halaman_data_pengguna_admin(): void
    {
        $regularUser = User::factory()->create([
            'name' => 'Ibu Biasa',
            'email' => 'ibu@gmail.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($regularUser)->get(route('admin.pengguna.index'));

        $response->assertRedirect();
    }

    /**
     * Test 3 (Acceptance Criteria 1): Daftar akun pengguna dapat dicari menurut NAMA.
     */
    public function test_daftar_akun_dapat_dicari_menurut_nama(): void
    {
        User::factory()->create([
            'name' => 'Ny. Ratna Sari',
            'email' => 'ratna.sari@email.com',
            'role' => 'user',
            'nik' => '3171025508920001',
        ]);

        User::factory()->create([
            'name' => 'Ny. Dewi Sartika',
            'email' => 'dewi.sartika@gmail.com',
            'role' => 'user',
            'nik' => '3171094901970003',
        ]);

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.index', [
            'search' => 'Ratna',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Ny. Ratna Sari');
        $response->assertSee('ratna.sari@email.com');
        $response->assertDontSee('Ny. Dewi Sartika');
    }

    /**
     * Test 4 (Acceptance Criteria 1): Daftar akun pengguna dapat dicari menurut EMAIL.
     */
    public function test_daftar_akun_dapat_dicari_menurut_email(): void
    {
        User::factory()->create([
            'name' => 'Ny. Ratna Sari',
            'email' => 'ratna.sari@email.com',
            'role' => 'user',
        ]);

        User::factory()->create([
            'name' => 'Ny. Dewi Sartika',
            'email' => 'dewi.sartika@gmail.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.index', [
            'search' => 'dewi.sartika@gmail.com',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Ny. Dewi Sartika');
        $response->assertSee('dewi.sartika@gmail.com');
        $response->assertDontSee('Ny. Ratna Sari');
    }

    /**
     * Test 5 (Acceptance Criteria 2): Jika pengguna tidak ditemukan, tampil pesan hasil kosong.
     */
    public function test_pencarian_pengguna_tidak_ditemukan_menampilkan_pesan_hasil_kosong(): void
    {
        User::factory()->create([
            'name' => 'Ny. Ratna Sari',
            'email' => 'ratna.sari@email.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.index', [
            'search' => 'NamaYangTidakAdaXYZ999',
        ]));

        $response->assertStatus(200);
        $response->assertSee('Pengguna tidak ditemukan');
        $response->assertSee('NamaYangTidakAdaXYZ999');
        $response->assertDontSee('Ny. Ratna Sari');
    }

    /**
     * Test 6: Akun admin/nakes tidak muncul di daftar akun pengguna pasien.
     */
    public function test_akun_admin_dan_nakes_tidak_muncul_di_daftar_pengguna(): void
    {
        User::factory()->create([
            'name' => 'Bidan Ani Staff',
            'email' => 'bidan.ani@puskesmas.go.id',
            'role' => 'bidan',
        ]);

        User::factory()->create([
            'name' => 'Ny. Siti Aminah',
            'email' => 'siti.aminah@yahoo.com',
            'role' => 'user',
        ]);

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.index'));

        $response->assertStatus(200);
        $response->assertSee('Ny. Siti Aminah');
        $response->assertDontSee('Bidan Ani Staff');
    }

    /**
     * Test 7: Admin dapat menambahkan akun pengguna baru secara manual dan melihat detailnya.
     */
    public function test_admin_dapat_menambah_pengguna_baru_dan_melihat_detailnya(): void
    {
        $response = $this->actingAs($this->nakes)->post(route('admin.pengguna.store'), [
            'name' => 'Ny. Linda Permata',
            'email' => 'linda.permata@gmail.com',
            'password' => 'rahasia123',
            'nik' => '3171084909950005',
            'no_telepon' => '087822334411',
            'alamat' => 'Jl. Kebon Sirih No. 42',
        ]);

        $response->assertRedirect(route('admin.pengguna.index'));
        $response->assertSessionHas('success');

        $created = User::where('email', 'linda.permata@gmail.com')->first();
        $this->assertNotNull($created);
        $this->assertEquals('user', $created->role);
        $this->assertTrue(Hash::check('rahasia123', $created->password));

        // Cek endpoint detail JSON untuk Modal Detail Profil
        $detailResponse = $this->actingAs($this->nakes)->getJson(route('admin.pengguna.show', $created->id));
        $detailResponse->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonPath('data.name', 'Ny. Linda Permata')
            ->assertJsonPath('data.email', 'linda.permata@gmail.com')
            ->assertJsonPath('data.nik', '3171084909950005');
    }

    /**
     * Test 8: Admin dapat mengubah status aktif/nonaktif dan menghapus akun pengguna.
     */
    public function test_admin_dapat_toggle_status_dan_menghapus_pengguna(): void
    {
        $user = User::factory()->create([
            'name' => 'Tn. Hendra Gunawan',
            'email' => 'hendra.gunawan@email.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        // Toggle status ke inactive
        $toggleResp = $this->actingAs($this->nakes)->post(route('admin.pengguna.toggle-status', $user->id));
        $toggleResp->assertRedirect();
        $this->assertEquals('inactive', $user->fresh()->status);

        // Hapus pengguna
        $deleteResp = $this->actingAs($this->nakes)->delete(route('admin.pengguna.destroy', $user->id));
        $deleteResp->assertRedirect(route('admin.pengguna.index'));
        $this->assertDatabaseMissing('users', ['id' => $user->id]);
    }
}
