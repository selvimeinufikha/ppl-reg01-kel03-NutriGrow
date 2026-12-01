<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\PengingatAnak;
use App\Models\PengingatPemeriksaan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class JadwalDetailPemeriksaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $ibuA;
    protected User $ibuB;
    protected User $nakes;
    protected Kehamilan $kehamilanA;
    protected Anak $anakA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ibuA = User::factory()->create([
            'name' => 'Ibu Mawar',
            'email' => 'mawar.jadwal@example.com',
            'role' => 'user',
        ]);

        $this->ibuB = User::factory()->create([
            'name' => 'Ibu Kosong',
            'email' => 'kosong.jadwal@example.com',
            'role' => 'user',
        ]);

        $this->nakes = User::factory()->create([
            'name' => 'Bidan Mei',
            'email' => 'mei.jadwal@posyandu.id',
            'role' => 'nakes',
            'faskes_name' => 'Posyandu Melati',
        ]);

        $this->kehamilanA = Kehamilan::create([
            'user_id' => $this->ibuA->id,
            'kehamilan_ke' => 1,
            'hpht' => '2026-06-01',
            'hpl' => '2027-03-08',
            'status' => 'berlangsung',
            'gravida' => 'G1P0A0',
        ]);

        $this->anakA = Anak::create([
            'user_id' => $this->ibuA->id,
            'nama' => 'Adik Zaki',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => '2025-11-10',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_daftar_jadwal_dapat_disaring_dengan_tab_semua_segera_terlewat_dan_selesai(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 9, 0, 0));

        // 1. Jadwal Segera (Kehamilan: 5 Des 2026)
        $pemeriksaanSegera = PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilanA->id,
            'user_id' => $this->ibuA->id,
            'nakes_id' => $this->nakes->id,
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_periksa' => '2026-12-01',
            'jam_periksa' => '09:15',
            'usia_gestasi_minggu' => 26,
            'trimester' => 2,
            'berat_badan' => 62.0,
            'tekanan_darah' => '115/75',
            'sistol' => 115,
            'diastol' => 75,
            'lila' => 25.0,
            'hb' => 12.0,
            'tfu' => 25.0,
            'djj' => 142,
            'status_kek' => 'normal',
            'status_anemia' => 'normal',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko' => 'Normal',
            'catatan_klinis' => 'Kontrol segera pekan depan.',
            'tgl_kontrol_berikutnya' => '2026-12-05',
        ]);

        // 2. Jadwal Terlewat (Anak: 25 Nov 2026, belum selesai)
        $riwayatTerlewat = RiwayatTumbuhKembang::create([
            'anak_id' => $this->anakA->id,
            'nakes_id' => $this->nakes->id,
            'tanggal_pemeriksaan' => '2026-11-01',
            'usia_bulan' => 12,
            'berat_badan' => 9.5,
            'tinggi_badan' => 75.0,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
            'catatan_klinis' => 'Penimbangan bulanan.',
            'nama_nakes' => 'Bidan Mei',
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_kontrol_berikutnya' => '2026-11-25',
            'waktu_kontrol_berikutnya' => '09:00',
            'jenis_layanan_berikutnya' => 'Penimbangan Posyandu',
        ]);

        // 3. Jadwal Selesai (Anak: 15 Nov 2026, status selesai)
        $riwayatSelesai = RiwayatTumbuhKembang::create([
            'anak_id' => $this->anakA->id,
            'nakes_id' => $this->nakes->id,
            'tanggal_pemeriksaan' => '2026-10-15',
            'usia_bulan' => 11,
            'berat_badan' => 9.1,
            'tinggi_badan' => 74.0,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
            'catatan_klinis' => 'Imunisasi lengkap.',
            'nama_nakes' => 'Bidan Mei',
            'faskes_pemeriksa' => 'Posyandu Mawar',
            'tgl_kontrol_berikutnya' => '2026-11-15',
            'waktu_kontrol_berikutnya' => '10:30',
            'jenis_layanan_berikutnya' => 'Imunisasi',
            'rencana_imunisasi' => 'Campak / MR',
        ]);

        // Pastikan record pengingat terbentuk lalu tandai record ketiga selesai
        $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index'))->assertOk();
        $pengingatSelesai = PengingatAnak::where('riwayat_tumbuh_kembang_id', $riwayatSelesai->id)->firstOrFail();
        $pengingatSelesai->update(['status_pengiriman' => 'selesai']);

        // Tab Semua: memuat 5 Desember 2026 (Segera), 25 November 2026 (Terlewat), 15 November 2026 (Selesai)
        $resSemua = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index', ['status' => 'semua']));
        $resSemua->assertOk();
        $resSemua->assertSee('5 Desember 2026');
        $resSemua->assertSee('25 November 2026');
        $resSemua->assertSee('15 November 2026');

        // Tab Segera: hanya 5 Desember 2026
        $resSegera = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index', ['status' => 'segera']));
        $resSegera->assertOk();
        $resSegera->assertSee('5 Desember 2026');
        $resSegera->assertDontSee('25 November 2026');
        $resSegera->assertDontSee('15 November 2026');

        // Tab Terlewat: hanya 25 November 2026
        $resTerlewat = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index', ['status' => 'terlewat']));
        $resTerlewat->assertOk();
        $resTerlewat->assertSee('25 November 2026');
        $resTerlewat->assertDontSee('5 Desember 2026');
        $resTerlewat->assertDontSee('15 November 2026');

        // Tab Selesai: hanya 15 November 2026
        $resSelesai = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index', ['status' => 'selesai']));
        $resSelesai->assertOk();
        $resSelesai->assertSee('15 November 2026');
        $resSelesai->assertDontSee('5 Desember 2026');
        $resSelesai->assertDontSee('25 November 2026');

        // Pengguna tanpa pengingat melihat pesan "Belum ada pengingat"
        $resKosong = $this->actingAs($this->ibuB)->get(route('reminder-pemeriksaan.index'));
        $resKosong->assertOk();
        $resKosong->assertSee('Belum ada pengingat');

        // Cek detail jadwal pemeriksaan kehamilan (memuat jenis pemeriksaan, tanggal, waktu)
        $pengingatHamil = PengingatPemeriksaan::where('pemeriksaan_kehamilan_id', $pemeriksaanSegera->id)->firstOrFail();
        $detailHamil = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.jadwal.show', ['jenis' => 'kehamilan', 'id' => $pengingatHamil->id]));
        $detailHamil->assertOk();
        $detailHamil->assertSee('Pemeriksaan Kehamilan (ANC)');
        $detailHamil->assertSee('5 Desember 2026');
        $detailHamil->assertSee('09:15 WIB');
        $detailHamil->assertSee('Posyandu Melati');

        // Cek detail jadwal pemeriksaan anak (memuat jenis pemeriksaan, tanggal, waktu)
        $detailAnak = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.jadwal.show', ['jenis' => 'anak', 'id' => $pengingatSelesai->id]));
        $detailAnak->assertOk();
        $detailAnak->assertSee('Imunisasi');
        $detailAnak->assertSee('Adik Zaki');
        $detailAnak->assertSee('15 November 2026');
        $detailAnak->assertSee('10:30 WIB');

        // Pengguna lain tidak bisa membuka detail jadwal milik Ibu A
        $this->actingAs($this->ibuB)
            ->get(route('reminder-pemeriksaan.jadwal.show', ['jenis' => 'anak', 'id' => $pengingatSelesai->id]))
            ->assertNotFound();
    }
}
