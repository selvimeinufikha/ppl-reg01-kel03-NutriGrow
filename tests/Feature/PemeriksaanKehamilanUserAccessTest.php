<?php

namespace Tests\Feature;

use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PemeriksaanKehamilanUserAccessTest extends TestCase
{
    use RefreshDatabase;

    protected User $ibuA;
    protected User $ibuB;
    protected User $superadmin;
    protected User $nakesMelati;
    protected User $nakesMawar;
    protected Kehamilan $kehamilanA;
    protected PemeriksaanKehamilan $pemeriksaanLama;
    protected PemeriksaanKehamilan $pemeriksaanBaruBerisiko;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ibuA = User::factory()->create([
            'name' => 'Ibu Mawar',
            'email' => 'ibu.mawar@example.com',
            'role' => 'user',
        ]);

        $this->ibuB = User::factory()->create([
            'name' => 'Ibu Melati',
            'email' => 'sarah@nutrigrow.id', // sengaja memakai @nutrigrow.id dengan role user
            'role' => 'user',
        ]);

        $this->superadmin = User::factory()->create([
            'name' => 'Super Admin',
            'email' => 'superadmin@nutrigrow.id',
            'role' => 'superadmin',
        ]);

        $this->nakesMelati = User::factory()->create([
            'name' => 'Bidan Mei',
            'email' => 'mei@posyandu.id',
            'role' => 'nakes',
            'faskes_name' => 'Posyandu Melati',
        ]);

        $this->nakesMawar = User::factory()->create([
            'name' => 'Bidan Sari',
            'email' => 'sari@posyandu.id',
            'role' => 'nakes',
            'faskes_name' => 'Posyandu Mawar',
        ]);

        $this->kehamilanA = Kehamilan::create([
            'user_id' => $this->ibuA->id,
            'kehamilan_ke' => 1,
            'hpht' => '2026-06-01',
            'hpl' => '2027-03-08',
            'status' => 'berlangsung',
            'gravida' => 'G1P0A0',
        ]);

        $this->pemeriksaanLama = PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilanA->id,
            'user_id' => $this->ibuA->id,
            'nakes_id' => $this->nakesMelati->id,
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_periksa' => '2026-10-05',
            'usia_gestasi_minggu' => 18,
            'trimester' => 2,
            'berat_badan' => 58.0,
            'tekanan_darah' => '115/75',
            'sistol' => 115,
            'diastol' => 75,
            'lila' => 25.0,
            'hb' => 12.2,
            'tfu' => 18.0,
            'djj' => 140,
            'status_kek' => 'normal',
            'status_anemia' => 'normal',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko' => 'Normal',
            'catatan_klinis' => 'Pertahankan gizi seimbang.',
        ]);

        $this->pemeriksaanBaruBerisiko = PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilanA->id,
            'user_id' => $this->ibuA->id,
            'nakes_id' => $this->nakesMelati->id,
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_periksa' => '2026-11-15',
            'usia_gestasi_minggu' => 24,
            'trimester' => 2,
            'berat_badan' => 60.5,
            'tekanan_darah' => '120/80',
            'sistol' => 120,
            'diastol' => 80,
            'lila' => 22.0,
            'hb' => 9.8,
            'tfu' => 24.0,
            'djj' => 144,
            'status_kek' => 'risiko_kek',
            'status_anemia' => 'anemia_sedang',
            'status_tekanan_darah' => 'pra_hipertensi',
            'kesimpulan_risiko' => 'Risiko KEK, Anemia Sedang',
            'catatan_klinis' => 'Minum Tablet Tambah Darah 2x1 dan konsumsi PMT.',
        ]);
    }

    public function test_riwayat_diurutkan_berdasarkan_tanggal_dan_hanya_memuat_data_sendiri(): void
    {
        $response = $this->actingAs($this->ibuA)->get('/pemeriksaan-kehamilan');
        $response->assertStatus(200);
        $response->assertSeeInOrder(['15 November 2026', '05 Oktober 2026']);

        // Pastikan halaman riwayat tidak menyediakan tombol ubah atau hapus
        $response->assertDontSee('bukaModalEdit');
        $response->assertDontSee('konfirmasiHapus');
        $response->assertDontSee('Edit Data');
        $response->assertDontSee('Hapus');
    }

    public function test_pengguna_tanpa_riwayat_melihat_pesan_belum_tersedia(): void
    {
        $response = $this->actingAs($this->ibuB)->get('/pemeriksaan-kehamilan');
        $response->assertStatus(200);
        $response->assertSee('Data pemeriksaan belum tersedia');
        $response->assertDontSee('Minum Tablet Tambah Darah 2x1');
    }

    public function test_detail_pemeriksaan_menampilkan_hasil_catatan_dan_penanda_risiko(): void
    {
        $response = $this->actingAs($this->ibuA)->get("/pemeriksaan-kehamilan/{$this->pemeriksaanBaruBerisiko->id}");
        $response->assertStatus(200);
        $response->assertSee('60.5 kg');
        $response->assertSee('120/80 mmHg');
        $response->assertSee('22.0 cm');
        $response->assertSee('9.8 g/dL');
        $response->assertSee('Minum Tablet Tambah Darah 2x1 dan konsumsi PMT.');
        $response->assertSee('Penanda Risiko Ditemukan');
        $response->assertSee('Anemia Sedang');
        $response->assertSee('Risiko KEK');

        // Halaman detail juga tidak menyediakan tombol ubah/hapus bagi pengguna
        $response->assertDontSee('Edit Data');
        $response->assertDontSee('Hapus');

        // Pengguna lain tidak bisa membuka detail milik ibuA
        $this->actingAs($this->ibuB)
            ->get("/pemeriksaan-kehamilan/{$this->pemeriksaanBaruBerisiko->id}")
            ->assertStatus(404);
    }

    public function test_percobaan_mengubah_data_lewat_url_dan_api_oleh_pengguna_ditolak(): void
    {
        $id = $this->pemeriksaanBaruBerisiko->id;

        // Akses endpoint perubahan pada portal pengguna ditolak (403)
        $this->actingAs($this->ibuA)->get('/pemeriksaan-kehamilan/create')->assertStatus(403);
        $this->actingAs($this->ibuA)->get("/pemeriksaan-kehamilan/{$id}/edit")->assertStatus(403);
        $this->actingAs($this->ibuA)->post('/pemeriksaan-kehamilan', [])->assertStatus(403);
        $this->actingAs($this->ibuA)->put("/pemeriksaan-kehamilan/{$id}", [])->assertStatus(403);
        $this->actingAs($this->ibuA)->patch("/pemeriksaan-kehamilan/{$id}", [])->assertStatus(403);
        $this->actingAs($this->ibuA)->delete("/pemeriksaan-kehamilan/{$id}")->assertStatus(403);

        // API JSON pada endpoint pengguna juga ditolak (403)
        $this->actingAs($this->ibuA)->putJson("/pemeriksaan-kehamilan/{$id}", [])->assertStatus(403);
        $this->actingAs($this->ibuA)->deleteJson("/pemeriksaan-kehamilan/{$id}")->assertStatus(403);

        // Percobaan akses langsung ke endpoint admin/nakes oleh pengguna biasa (termasuk @nutrigrow.id) ditolak (403)
        foreach ([$this->ibuA, $this->ibuB] as $pengguna) {
            $this->actingAs($pengguna)->getJson("/admin/pemeriksaan-kehamilan/{$id}/edit")->assertStatus(403);
            $this->actingAs($pengguna)->post('/admin/pemeriksaan-kehamilan', [])->assertStatus(403);
            $this->actingAs($pengguna)->put("/admin/pemeriksaan-kehamilan/{$id}", [])->assertStatus(403);
            $this->actingAs($pengguna)->delete("/admin/pemeriksaan-kehamilan/{$id}")->assertStatus(403);
            $this->actingAs($pengguna)->putJson("/admin/pemeriksaan-kehamilan/{$id}", [])->assertStatus(403);
            $this->actingAs($pengguna)->deleteJson("/admin/pemeriksaan-kehamilan/{$id}")->assertStatus(403);
        }

        // Superadmin tetap read-only (403 pada API mutasi)
        $this->actingAs($this->superadmin)->getJson("/admin/pemeriksaan-kehamilan/{$id}/edit")->assertStatus(403);
        $this->actingAs($this->superadmin)->putJson("/admin/pemeriksaan-kehamilan/{$id}", [])->assertStatus(403);
        $this->actingAs($this->superadmin)->deleteJson("/admin/pemeriksaan-kehamilan/{$id}")->assertStatus(403);

        // Nakes dari posyandu lain ditolak (403), hanya nakes posyandu pencatat yang diizinkan
        $this->actingAs($this->nakesMawar)->getJson("/admin/pemeriksaan-kehamilan/{$id}/edit")->assertStatus(403);
        $this->actingAs($this->nakesMawar)->putJson("/admin/pemeriksaan-kehamilan/{$id}", [])->assertStatus(403);
        $this->actingAs($this->nakesMawar)->deleteJson("/admin/pemeriksaan-kehamilan/{$id}")->assertStatus(403);

        $this->actingAs($this->nakesMelati)->getJson("/admin/pemeriksaan-kehamilan/{$id}/edit")->assertStatus(200);
        $this->actingAs($this->nakesMelati)->putJson("/admin/pemeriksaan-kehamilan/{$id}", [
            'tgl_periksa' => '2026-11-15',
            'usia_gestasi_minggu' => 24,
            'berat_badan' => 61.0,
            'tekanan_darah' => '118/78',
            'lila' => 24.0,
            'hb' => 11.5,
            'tfu' => 24.0,
            'djj' => 142,
            'catatan_klinis' => 'Diperbarui oleh nakes berwenang.',
            'tgl_kontrol_berikutnya' => '2026-12-15',
        ])->assertStatus(200);
    }
}
