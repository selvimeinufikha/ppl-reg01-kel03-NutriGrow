<?php

namespace Tests\Feature;

use App\Models\Pasangan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DataPasanganFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_halaman_data_pasangan_tampil_dan_bisa_simpan_serta_tampilkan_error_dalam_modal(): void
    {
        $user = User::factory()->create(['role' => 'user']);

        // 1. Halaman index tampil bersih & status pasangan otomatis Suami tanpa dropdown pilihan
        $this->actingAs($user)
            ->get(route('pasangan.index'))
            ->assertStatus(200)
            ->assertSee('Lengkapi Data Pasangan')
            ->assertSee('name="status_pasangan" value="suami"', false)
            ->assertSee('value="Suami"', false)
            ->assertDontSee('<select id="pasangan_status"', false)
            ->assertDontSee('Calon Istri');

        // 2. Simpan data pasangan valid (format dari modal DataPasangan/index.blade.php)
        $response = $this->actingAs($user)->post(route('pasangan.store'), [
            '_form_type'      => 'pasangan',
            'nama'            => 'Ahmad Fauzi',
            'tanggal_lahir'   => '1994-06-15',
            'status_pasangan' => 'suami',
            'golongan_darah'  => 'A',
            'pekerjaan'       => 'Karyawan Swasta',
            'no_telepon'      => '081234567890',
            'nik'             => '3201234567890001',
            'alamat'          => 'Jl. Melati No. 10',
        ]);

        $response->assertRedirect(route('pasangan.index'));
        $response->assertSessionHas('success');

        $pasangan = Pasangan::where('user_id', $user->id)->first();
        $this->assertNotNull($pasangan);
        $this->assertSame('Ahmad Fauzi', $pasangan->nama);
        $this->assertSame('A', $pasangan->golongan_darah);

        // 3. Validasi gagal menampilkan pesan error langsung di dalam modal
        $user2 = User::factory()->create(['role' => 'user']);
        $failResp = $this->actingAs($user2)
            ->from(route('pasangan.index'))
            ->followingRedirects()
            ->post(route('pasangan.store'), [
                '_form_type'    => 'pasangan',
                'nama'          => 'Calon Suami',
                'tanggal_lahir' => now()->format('Y-m-d'),
            ]);

        $failResp->assertStatus(200);
        $failResp->assertSee('Gagal menyimpan data pasangan:');
        $failResp->assertSee('Tanggal lahir harus sebelum hari ini.');
    }
}
