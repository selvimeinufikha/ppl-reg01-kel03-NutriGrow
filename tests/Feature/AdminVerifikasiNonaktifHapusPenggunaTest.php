<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AdminVerifikasiNonaktifHapusPenggunaTest extends TestCase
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

    public function test_halaman_data_pengguna_menampilkan_komponen_aksi_dan_dialog_konfirmasi(): void
    {
        $pasien = User::factory()->create([
            'name' => 'Ny. Rina Marlina',
            'email' => 'rina.marlina@email.com',
            'role' => 'user',
            'status' => 'active',
            'verified_at' => null,
        ]);

        $response = $this->actingAs($this->nakes)->get(route('admin.pengguna.index'));

        $response->assertStatus(200);
        $response->assertSee('Verifikasi');
        $response->assertSee('Nonaktifkan Akun');
        $response->assertSee('Hapus Akun Pengguna');
        $response->assertSee('confirmAccountActionModal');
        $response->assertSee('confirmActionCancelBtn');
        $response->assertSee('Konfirmasi Verifikasi Akun');
        $response->assertSee('Konfirmasi Nonaktifkan Akun');
        $response->assertSee('Konfirmasi Hapus Akun');
        $response->assertSee(route('admin.pengguna.verify', $pasien->id), false);
    }

    public function test_admin_berhasil_memverifikasi_akun_pengguna_setelah_konfirmasi(): void
    {
        $pasien = User::factory()->create([
            'name' => 'Ny. Kartika Sari',
            'email' => 'kartika.sari@email.com',
            'role' => 'user',
            'status' => 'active',
            'verified_at' => null,
        ]);

        $response = $this->actingAs($this->nakes)->post(route('admin.pengguna.verify', $pasien->id), [
            'confirmed' => '1',
        ]);

        $response->assertRedirect();
        $response->assertSessionHas('success');

        $pasien->refresh();
        $this->assertNotNull($pasien->verified_at);
        $this->assertEquals($this->nakes->id, $pasien->verified_by);

        $indexResp = $this->actingAs($this->nakes)->get(route('admin.pengguna.index'));
        $indexResp->assertStatus(200);
        $indexResp->assertSee('Terverifikasi Faskes');
    }

    public function test_admin_berhasil_menonaktifkan_dan_mengaktifkan_kembali_akun_pengguna(): void
    {
        $pasien = User::factory()->create([
            'name' => 'Ny. Dewi Lestari',
            'email' => 'dewi.lestari@email.com',
            'password' => Hash::make('password123'),
            'role' => 'user',
            'status' => 'active',
        ]);

        // Nonaktifkan akun
        $deactivateResp = $this->actingAs($this->nakes)->post(route('admin.pengguna.toggle-status', $pasien->id), [
            'confirmed' => '1',
        ]);
        $deactivateResp->assertRedirect();
        $deactivateResp->assertSessionHas('success');
        $this->assertEquals('inactive', $pasien->fresh()->status);

        // Pastikan pengguna nonaktif tidak dapat login
        auth()->logout();
        $loginResp = $this->post(route('login.submit'), [
            'email' => 'dewi.lestari@email.com',
            'password' => 'password123',
        ]);
        $loginResp->assertSessionHasErrors('login_error');
        $this->assertGuest();

        // Aktifkan kembali akun
        $activateResp = $this->actingAs($this->nakes)->post(route('admin.pengguna.toggle-status', $pasien->id), [
            'confirmed' => '1',
        ]);
        $activateResp->assertRedirect();
        $this->assertEquals('active', $pasien->fresh()->status);
    }

    public function test_admin_berhasil_menghapus_akun_pengguna_setelah_konfirmasi(): void
    {
        $pasien = User::factory()->create([
            'name' => 'Ny. Siska Amelia',
            'email' => 'siska.amelia@email.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        $response = $this->actingAs($this->nakes)->delete(route('admin.pengguna.destroy', $pasien->id), [
            'confirmed' => '1',
        ]);

        $response->assertRedirect(route('admin.pengguna.index'));
        $response->assertSessionHas('success');
        $this->assertDatabaseMissing('users', ['id' => $pasien->id]);
    }

    public function test_pembatalan_konfirmasi_verifikasi_nonaktif_dan_hapus_tidak_mengubah_data(): void
    {
        $pasien = User::factory()->create([
            'name' => 'Ny. Nadia Kusuma',
            'email' => 'nadia.kusuma@email.com',
            'role' => 'user',
            'status' => 'active',
            'verified_at' => null,
            'verified_by' => null,
        ]);

        // 1. Batalkan verifikasi
        $cancelVerify = $this->actingAs($this->nakes)->post(route('admin.pengguna.verify', $pasien->id), [
            'confirmed' => '0',
        ]);
        $cancelVerify->assertRedirect();
        $this->assertNull($pasien->fresh()->verified_at);
        $this->assertNull($pasien->fresh()->verified_by);

        // 2. Batalkan nonaktifkan
        $cancelToggle = $this->actingAs($this->nakes)->post(route('admin.pengguna.toggle-status', $pasien->id), [
            'confirmed' => '0',
        ]);
        $cancelToggle->assertRedirect();
        $this->assertEquals('active', $pasien->fresh()->status);

        // 3. Batalkan hapus
        $cancelDelete = $this->actingAs($this->nakes)->delete(route('admin.pengguna.destroy', $pasien->id), [
            'confirmed' => '0',
        ]);
        $cancelDelete->assertRedirect();
        $this->assertDatabaseHas('users', [
            'id' => $pasien->id,
            'email' => 'nadia.kusuma@email.com',
            'status' => 'active',
        ]);
    }

    public function test_pengguna_biasa_dan_guest_ditolak_menjalankan_aksi_verifikasi_nonaktif_hapus(): void
    {
        $target = User::factory()->create([
            'name' => 'Ny. Target Pasien',
            'email' => 'target.pasien@email.com',
            'role' => 'user',
            'status' => 'active',
            'verified_at' => null,
        ]);

        // Guest ditolak
        $this->post(route('admin.pengguna.verify', $target->id), ['confirmed' => '1'])->assertRedirect();
        $this->post(route('admin.pengguna.toggle-status', $target->id), ['confirmed' => '1'])->assertRedirect();
        $this->delete(route('admin.pengguna.destroy', $target->id), ['confirmed' => '1'])->assertRedirect();

        // Pengguna biasa (role: user) ditolak
        $regularUser = User::factory()->create([
            'name' => 'Pengguna Biasa',
            'email' => 'biasa.user@email.com',
            'role' => 'user',
        ]);

        $this->actingAs($regularUser)->post(route('admin.pengguna.verify', $target->id), ['confirmed' => '1'])->assertRedirect();
        $this->actingAs($regularUser)->post(route('admin.pengguna.toggle-status', $target->id), ['confirmed' => '1'])->assertRedirect();
        $this->actingAs($regularUser)->delete(route('admin.pengguna.destroy', $target->id), ['confirmed' => '1'])->assertRedirect();

        $fresh = $target->fresh();
        $this->assertNotNull($fresh);
        $this->assertNull($fresh->verified_at);
        $this->assertEquals('active', $fresh->status);
    }

    public function test_akun_admin_atau_nakes_tidak_dapat_diverifikasi_dinonaktifkan_atau_dihapus_lewat_endpoint_pengguna(): void
    {
        $adminLain = User::factory()->create([
            'name' => 'Admin Faskes',
            'email' => 'admin.faskes@puskesmas.go.id',
            'role' => 'admin',
            'status' => 'active',
        ]);

        $this->actingAs($this->nakes)->post(route('admin.pengguna.verify', $adminLain->id), ['confirmed' => '1'])->assertStatus(404);
        $this->actingAs($this->nakes)->post(route('admin.pengguna.toggle-status', $adminLain->id), ['confirmed' => '1'])->assertStatus(404);
        $this->actingAs($this->nakes)->delete(route('admin.pengguna.destroy', $adminLain->id), ['confirmed' => '1'])->assertStatus(404);

        $this->assertDatabaseHas('users', [
            'id' => $adminLain->id,
            'status' => 'active',
        ]);
    }
}
