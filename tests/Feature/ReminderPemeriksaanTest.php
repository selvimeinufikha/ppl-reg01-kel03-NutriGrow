<?php

namespace Tests\Feature;

use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\PengingatPemeriksaan;
use App\Models\User;
use App\Services\PengingatPemeriksaanService;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReminderPemeriksaanTest extends TestCase
{
    use RefreshDatabase;

    protected User $ibuA;
    protected User $ibuB;
    protected User $nakes;
    protected Kehamilan $kehamilanA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ibuA = User::factory()->create([
            'name' => 'Ibu Mawar',
            'email' => 'mawar@example.com',
            'role' => 'user',
        ]);

        $this->ibuB = User::factory()->create([
            'name' => 'Ibu Melati',
            'email' => 'melati@example.com',
            'role' => 'user',
        ]);

        $this->nakes = User::factory()->create([
            'name' => 'Bidan Mei',
            'email' => 'mei@posyandu.id',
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
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pengingat_dibuat_dari_tanggal_kontrol_berikutnya_yang_diinput_tenaga_kesehatan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 9, 0, 0));

        $response = $this->actingAs($this->nakes)->post(route('admin.pemeriksaan.store'), [
            'kehamilan_id' => $this->kehamilanA->id,
            'tgl_periksa' => '2026-12-01',
            'usia_gestasi_minggu' => 26,
            'berat_badan' => 62.5,
            'tekanan_darah' => '118/76',
            'lila' => 25.5,
            'hb' => 12.1,
            'tfu' => 26.0,
            'djj' => 144,
            'catatan_klinis' => 'Lanjutkan konsumsi tablet tambah darah.',
            'tgl_kontrol_berikutnya' => '2026-12-15',
        ]);

        $response->assertRedirect();

        $pemeriksaan = PemeriksaanKehamilan::firstOrFail();
        $this->assertEquals('2026-12-15', $pemeriksaan->tgl_kontrol_berikutnya->format('Y-m-d'));

        $this->assertDatabaseHas('pengingat_pemeriksaans', [
            'user_id' => $this->ibuA->id,
            'pemeriksaan_kehamilan_id' => $pemeriksaan->id,
            'hari_sebelum' => 3,
            'faskes_tujuan' => 'Posyandu Melati',
            'nama_pemeriksa' => 'Bidan Mei',
            'status_pengiriman' => 'terjadwal',
        ]);

        $pengingat = PengingatPemeriksaan::where('pemeriksaan_kehamilan_id', $pemeriksaan->id)->firstOrFail();
        $this->assertEquals('2026-12-15', $pengingat->tgl_kontrol->format('Y-m-d'));
        $this->assertEquals('2026-12-12', $pengingat->tgl_mulai_pengingat->format('Y-m-d')); // H-3 sebelum 15 Des 2026
    }

    public function test_pengingat_belum_dikirim_sebelum_h_minus_3_dan_otomatis_tampil_saat_memasuki_h_minus_3(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 8, 0, 0));

        $pemeriksaan = PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilanA->id,
            'user_id' => $this->ibuA->id,
            'nakes_id' => $this->nakes->id,
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_periksa' => '2026-12-01',
            'usia_gestasi_minggu' => 26,
            'trimester' => 2,
            'berat_badan' => 62.5,
            'tekanan_darah' => '118/76',
            'sistol' => 118,
            'diastol' => 76,
            'lila' => 25.5,
            'hb' => 12.1,
            'tfu' => 26.0,
            'djj' => 144,
            'status_kek' => 'normal',
            'status_anemia' => 'normal',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko' => 'Normal',
            'catatan_klinis' => 'Kontrol rutin bulan depan.',
            'tgl_kontrol_berikutnya' => '2026-12-10',
        ]);

        // 1. Pada H-5 (5 Des 2026): belum masuk H-3 (7 Des 2026) -> status tetap terjadwal, 0 notifikasi dikirim
        Carbon::setTestNow(Carbon::create(2026, 12, 5, 7, 0, 0));
        $service = app(PengingatPemeriksaanService::class);
        $sentAtH5 = $service->sinkronisasiDanKirim();

        $this->assertSame(0, $sentAtH5);
        $this->assertEquals(0, $this->ibuA->notifications()->count());

        $pengingat = PengingatPemeriksaan::where('pemeriksaan_kehamilan_id', $pemeriksaan->id)->firstOrFail();
        $this->assertEquals('terjadwal', $pengingat->status_pengiriman);

        // Halaman user menampilkan jadwal pada daftar mendatang, bukan pengingat aktif
        $pageH5 = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index'));
        $pageH5->assertOk();
        $pageH5->assertSee('Tidak ada jadwal kontrol dalam rentang pengingat aktif saat ini.');
        $pageH5->assertSee('7 Desember 2026');

        // 2. Pada H-2 (8 Des 2026): sebelum jadwal tiba -> command mengirim notifikasi & pengingat tampil aktif
        Carbon::setTestNow(Carbon::create(2026, 12, 8, 7, 0, 0));
        $this->artisan('pengingat:kirim-pemeriksaan')->assertSuccessful();

        $pengingat->refresh();
        $this->assertEquals('terkirim', $pengingat->status_pengiriman);
        $this->assertNotNull($pengingat->terkirim_at);
        $this->assertEquals(1, $this->ibuA->notifications()->count());

        $pageH2 = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index'));
        $pageH2->assertOk();
        $pageH2->assertSee('Pengingat Kontrol Pemeriksaan Kehamilan');
        $pageH2->assertSee('2 Hari Lagi (H-2)');
        $pageH2->assertSee('Posyandu Melati');

        // Dashboard pengguna juga menampilkan reminder aktif sebelum jadwal tiba
        $dashboard = $this->actingAs($this->ibuA)->get(route('dashboard.pengguna'));
        $dashboard->assertOk();
        $dashboard->assertSee('Pengingat Kontrol Pemeriksaan Kehamilan');
        $dashboard->assertSee('2 Hari Lagi (H-2)');
    }

    public function test_pembaruan_jadwal_kontrol_oleh_nakes_memperbarui_pengingat_dan_pembatasan_akses_pengguna_lain(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 10, 0, 0));

        $pemeriksaan = PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilanA->id,
            'user_id' => $this->ibuA->id,
            'nakes_id' => $this->nakes->id,
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_periksa' => '2026-12-01',
            'usia_gestasi_minggu' => 26,
            'trimester' => 2,
            'berat_badan' => 62.5,
            'tekanan_darah' => '118/76',
            'sistol' => 118,
            'diastol' => 76,
            'lila' => 25.5,
            'hb' => 12.1,
            'tfu' => 26.0,
            'djj' => 144,
            'status_kek' => 'normal',
            'status_anemia' => 'normal',
            'status_tekanan_darah' => 'optimal',
            'kesimpulan_risiko' => 'Normal',
            'catatan_klinis' => 'Evaluasi mingguan.',
            'tgl_kontrol_berikutnya' => '2026-12-10',
        ]);

        // Nakes mengubah jadwal kontrol menjadi tanggal 2026-12-03 (berjarak 2 hari -> langsung aktif H-0..H-3)
        $this->actingAs($this->nakes)->put(route('admin.pemeriksaan.update', $pemeriksaan->id), [
            'tgl_periksa' => '2026-12-01',
            'usia_gestasi_minggu' => 26,
            'berat_badan' => 62.5,
            'tekanan_darah' => '118/76',
            'lila' => 25.5,
            'hb' => 12.1,
            'tfu' => 26.0,
            'djj' => 144,
            'catatan_klinis' => 'Kontrol dipercepat karena evaluasi tekanan darah.',
            'tgl_kontrol_berikutnya' => '2026-12-03',
        ])->assertRedirect();

        $pengingat = PengingatPemeriksaan::where('pemeriksaan_kehamilan_id', $pemeriksaan->id)->firstOrFail();
        $this->assertEquals('2026-12-03', $pengingat->tgl_kontrol->format('Y-m-d'));
        $this->assertEquals('2026-12-01', $pengingat->tgl_mulai_pengingat->format('Y-m-d'));
        $this->assertEquals('terkirim', $pengingat->status_pengiriman);

        // Ibu B tidak dapat melihat atau mengubah status pengingat milik Ibu A
        $pageIbuB = $this->actingAs($this->ibuB)->get(route('reminder-pemeriksaan.index'));
        $pageIbuB->assertOk();
        $pageIbuB->assertSee('Belum ada pengingat jadwal kontrol pemeriksaan kehamilan maupun penimbangan dan imunisasi anak.');
        $pageIbuB->assertDontSee('Kontrol dipercepat');

        $this->actingAs($this->ibuB)
            ->post(route('reminder-pemeriksaan.baca', $pengingat->id))
            ->assertNotFound();

        $this->actingAs($this->ibuB)
            ->post(route('reminder-pemeriksaan.selesai', $pengingat->id))
            ->assertNotFound();

        // Ibu A dapat menandai dibaca lalu selesai kontrol
        $this->actingAs($this->ibuA)
            ->post(route('reminder-pemeriksaan.baca', $pengingat->id))
            ->assertRedirect(route('reminder-pemeriksaan.index'));

        $this->assertEquals('dibaca', $pengingat->fresh()->status_pengiriman);

        $this->actingAs($this->ibuA)
            ->post(route('reminder-pemeriksaan.selesai', $pengingat->id))
            ->assertRedirect(route('reminder-pemeriksaan.index'));

        $this->assertEquals('selesai', $pengingat->fresh()->status_pengiriman);
    }
}
