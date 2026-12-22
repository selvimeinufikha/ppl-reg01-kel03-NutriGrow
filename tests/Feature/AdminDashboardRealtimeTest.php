<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardRealtimeTest extends TestCase
{
    use RefreshDatabase;

    public function test_dashboard_admin_kosong_saat_belum_ada_data_pasien(): void
    {
        $admin = User::factory()->create([
            'name' => 'Bidan Mei',
            'role' => 'admin',
            'status' => 'active',
            'faskes_name' => 'Posyandu Melati',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Bidan Mei');
        $response->assertSee('Belum Ada Data Pengukuran Anak Tercatat');
        $response->assertSee('Belum Ada Data Pemeriksaan Kehamilan Tercatat');
        $response->assertSee('Tidak Ada Peringatan Klinis Mendesak');
        $response->assertDontSee('1.428');
        $response->assertDontSee('1.116');
        $response->assertDontSee('An. Muhammad Rayyan');
        $response->assertDontSee('An. Dimas Nugraha');
        $response->assertDontSee('Ny. Linda Permata');
    }

    public function test_dashboard_admin_menampilkan_statistik_dan_peringatan_realtime_dari_database(): void
    {
        $admin = User::factory()->create([
            'name' => 'Bidan Mei',
            'role' => 'admin',
            'status' => 'active',
            'faskes_name' => 'Posyandu Melati',
        ]);

        $ibu = User::factory()->create([
            'name' => 'Ibu Mawar',
            'role' => 'user',
            'status' => 'active',
            'verified_at' => now(),
        ]);

        $kehamilan = Kehamilan::create([
            'user_id' => $ibu->id,
            'kehamilan_ke' => 1,
            'gravida' => 'G1P0A0',
            'hpht' => Carbon::now()->subWeeks(30)->format('Y-m-d'),
            'hpl' => Carbon::now()->addWeeks(10)->format('Y-m-d'),
            'status' => 'berlangsung',
        ]);

        PemeriksaanKehamilan::create([
            'kehamilan_id' => $kehamilan->id,
            'user_id' => $ibu->id,
            'nakes_id' => $admin->id,
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_periksa' => Carbon::today()->format('Y-m-d'),
            'usia_gestasi_minggu' => 30,
            'trimester' => 3,
            'berat_badan' => 52.0,
            'tekanan_darah' => '115/75',
            'sistol' => 115,
            'diastol' => 75,
            'status_tekanan_darah' => 'normal',
            'lila' => 21.8,
            'hb' => 11.8,
            'catatan_klinis' => 'Perlu PMT Pemulihan',
        ]);

        $anak = Anak::create([
            'user_id' => $ibu->id,
            'nama' => 'Adik Natasya',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::now()->subMonths(18)->format('Y-m-d'),
            'berat_lahir' => 2.30,
            'panjang_lahir' => 47.0,
        ]);

        RiwayatTumbuhKembang::create([
            'anak_id' => $anak->id,
            'nakes_id' => $admin->id,
            'tanggal_pemeriksaan' => Carbon::today()->format('Y-m-d'),
            'usia_bulan' => 18,
            'berat_badan' => 7.9,
            'tinggi_badan' => 71.5,
            'z_score_tb_u' => -2.6,
            'z_score_bb_u' => -2.3,
            'status_pertumbuhan' => 'Stunting / Perlu Intervensi',
            'status_type' => 'danger',
            'faskes_pemeriksa' => 'Posyandu Melati',
            'catatan_klinis' => 'Rujuk poli gizi anak',
        ]);

        $response = $this->actingAs($admin)->get(route('admin.dashboard'));

        $response->assertOk();
        $response->assertSee('Adik Natasya');
        $response->assertSee('Ibu Mawar');
        $response->assertSee('1 terverifikasi faskes');
        $response->assertSee('1 Ibu Hamil di Trimester 3');
        $response->assertSee('IBU HAMIL RISIKO KEK');
        $response->assertSee('STUNTING TB/U -2.6 SD');
        $response->assertDontSee('An. Dimas Nugraha');
        $response->assertDontSee('Ny. Linda Permata');
    }
}
