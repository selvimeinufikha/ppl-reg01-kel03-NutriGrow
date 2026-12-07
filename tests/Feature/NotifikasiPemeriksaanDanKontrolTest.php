<?php

namespace Tests\Feature;

use App\Models\Kehamilan;
use App\Models\Notifikasi;
use App\Models\PemeriksaanKehamilan;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiPemeriksaanDanKontrolTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;
    private User $ibuHamil;
    private User $ibuHamilLain;
    private Kehamilan $kehamilan;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nakes = User::factory()->create([
            'name' => 'Bidan Nurul Fitriah',
            'email' => 'bidan.nurul@puskesmas.go.id',
            'role' => 'nakes',
            'faskes_name' => 'Posyandu Mawar 1',
            'status' => 'active',
        ]);

        $this->ibuHamil = User::factory()->create([
            'name' => 'Ibu Rina Kartika',
            'email' => 'rina.ibu@gmail.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->ibuHamilLain = User::factory()->create([
            'name' => 'Ibu Sinta Dewi',
            'email' => 'sinta.ibu@gmail.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->kehamilan = Kehamilan::create([
            'user_id' => $this->ibuHamil->id,
            'gravida' => 'G1P0A0',
            'hpht' => Carbon::today()->subWeeks(20)->format('Y-m-d'),
            'status' => 'berlangsung',
        ]);
    }

    /**
     * AC 1, AC 2 & Technical Task 1, 2, 3:
     * Notifikasi dibuat otomatis dengan status belum dibaca saat Nakes menyimpan hasil pemeriksaan.
     */
    public function test_notifikasi_dibuat_belum_dibaca_saat_nakes_menyimpan_hasil_pemeriksaan(): void
    {
        $tglPeriksa = Carbon::today()->format('Y-m-d');
        $tglKontrolJauh = Carbon::today()->addDays(14)->format('Y-m-d');

        $response = $this->actingAs($this->nakes)->post(route('admin.pemeriksaan.store'), [
            'kehamilan_id' => $this->kehamilan->id,
            'tgl_periksa' => $tglPeriksa,
            'usia_gestasi_minggu' => 20,
            'berat_badan' => 58.5,
            'tekanan_darah' => '115/75',
            'lila' => 25.0,
            'hb' => 12.2,
            'tfu' => 20.0,
            'djj' => 144,
            'catatan_klinis' => 'Kondisi ibu dan janin sehat, lanjutkan konsumsi TTD.',
            'tgl_kontrol_berikutnya' => $tglKontrolJauh,
        ]);

        $response->assertRedirect(route('admin.pemeriksaan.index'));

        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->ibuHamil->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Hasil Pemeriksaan Kehamilan Baru',
            'is_read' => false,
        ]);

        // Pastikan relasi Eloquent User <-> Notifikasi berjalan
        $this->assertCount(1, $this->ibuHamil->notifikasis);
        $this->assertCount(1, $this->ibuHamil->notifikasisBelumDibaca);

        $notif = $this->ibuHamil->notifikasis->first();
        $this->assertFalse($notif->is_read);
        $this->assertNull($notif->read_at);
        $this->assertSame($this->ibuHamil->id, $notif->user->id);
        $this->assertStringContainsString('Posyandu Mawar 1', $notif->pesan);
    }

    /**
     * AC 1, AC 2 & Technical Task 4:
     * Notifikasi otomatis dibuat (status belum dibaca) saat jadwal kontrol mendekat (<= 3 hari),
     * dan tidak menduplikasi saat halaman dibuka kembali.
     */
    public function test_notifikasi_jadwal_kontrol_mendekat_otomatis_dibuat_tanpa_duplikasi(): void
    {
        $tglKontrolMendekat = Carbon::today()->addDays(2)->format('Y-m-d');

        $pemeriksaan = PemeriksaanKehamilan::create([
            'kehamilan_id' => $this->kehamilan->id,
            'user_id' => $this->ibuHamil->id,
            'nakes_id' => $this->nakes->id,
            'faskes_pemeriksa' => 'Posyandu Mawar 1',
            'tgl_periksa' => Carbon::today()->subDays(12)->format('Y-m-d'),
            'usia_gestasi_minggu' => 18,
            'trimester' => 2,
            'berat_badan' => 57.5,
            'tekanan_darah' => '110/70',
            'sistol' => 110,
            'diastol' => 70,
            'lila' => 24.8,
            'hb' => 12.0,
            'kesimpulan_risiko' => 'Normal',
            'tgl_kontrol_berikutnya' => $tglKontrolMendekat,
        ]);

        // Kunjungan pertama ke halaman notifikasi -> otomatis buat pengingat jadwal kontrol
        $response1 = $this->actingAs($this->ibuHamil)->get(route('notifikasi.index'));
        $response1->assertStatus(200);
        $response1->assertSee('Jadwal Kontrol Kehamilan Mendekat (2 Hari Lagi)');
        $response1->assertSee('Belum Dibaca');

        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->ibuHamil->id,
            'pemeriksaan_kehamilan_id' => $pemeriksaan->id,
            'jenis' => Notifikasi::JENIS_JADWAL_KONTROL,
            'is_read' => false,
        ]);

        // Kunjungan ulang ke dashboard -> tidak menduplikasi notifikasi jadwal kontrol yang sama
        $response2 = $this->actingAs($this->ibuHamil)->get(route('dashboard.pengguna'));
        $response2->assertStatus(200);

        $jumlahNotifKontrol = Notifikasi::where('user_id', $this->ibuHamil->id)
            ->where('pemeriksaan_kehamilan_id', $pemeriksaan->id)
            ->where('jenis', Notifikasi::JENIS_JADWAL_KONTROL)
            ->count();

        $this->assertSame(1, $jumlahNotifKontrol);
    }

    /**
     * AC 1 & AC 2: Jika Nakes menyimpan pemeriksaan sekaligus jadwal kontrol <= 3 hari lagi,
     * notifikasi hasil pemeriksaan DAN jadwal kontrol mendekat langsung dibuat berstatus belum dibaca.
     */
    public function test_simpan_pemeriksaan_dengan_jadwal_kontrol_besok_membuat_dua_notifikasi_belum_dibaca(): void
    {
        $response = $this->actingAs($this->nakes)->post(route('admin.pemeriksaan.store'), [
            'kehamilan_id' => $this->kehamilan->id,
            'tgl_periksa' => Carbon::today()->format('Y-m-d'),
            'usia_gestasi_minggu' => 28,
            'berat_badan' => 61.0,
            'tekanan_darah' => '120/80',
            'lila' => 24.5,
            'hb' => 11.8,
            'tfu' => 28.0,
            'djj' => 142,
            'catatan_klinis' => 'Perlu kontrol ulang besok untuk evaluasi tekanan darah.',
            'tgl_kontrol_berikutnya' => Carbon::today()->addDay()->format('Y-m-d'),
        ]);

        $response->assertRedirect(route('admin.pemeriksaan.index'));

        $this->assertSame(2, Notifikasi::untukUser($this->ibuHamil->id)->belumDibaca()->count());
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->ibuHamil->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'is_read' => false,
        ]);
        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->ibuHamil->id,
            'jenis' => Notifikasi::JENIS_JADWAL_KONTROL,
            'is_read' => false,
        ]);
    }

    /**
     * Technical Task 5 & Isolasi Pengguna:
     * Halaman pengguna hanya menampilkan notifikasi milik akun sendiri.
     */
    public function test_halaman_notifikasi_dan_dashboard_hanya_menampilkan_notifikasi_milik_ibu_sendiri(): void
    {
        Notifikasi::create([
            'user_id' => $this->ibuHamil->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Hasil Pemeriksaan Ibu Rina',
            'pesan' => 'Pemeriksaan kehamilan tanggal hari ini berhasil disimpan.',
            'is_read' => false,
        ]);

        Notifikasi::create([
            'user_id' => $this->ibuHamilLain->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Rahasia Pemeriksaan Ibu Sinta',
            'pesan' => 'Ini milik ibu lain.',
            'is_read' => false,
        ]);

        $dashResponse = $this->actingAs($this->ibuHamil)->get(route('dashboard.pengguna'));
        $dashResponse->assertStatus(200);
        $dashResponse->assertSee('Hasil Pemeriksaan Ibu Rina');
        $dashResponse->assertSee('1 Belum Dibaca');
        $dashResponse->assertDontSee('Rahasia Pemeriksaan Ibu Sinta');

        $listResponse = $this->actingAs($this->ibuHamil)->get(route('notifikasi.index'));
        $listResponse->assertStatus(200);
        $listResponse->assertSee('Hasil Pemeriksaan Ibu Rina');
        $listResponse->assertSee('Belum Dibaca');
        $listResponse->assertDontSee('Rahasia Pemeriksaan Ibu Sinta');
    }

    /**
     * Pengguna dapat menandai notifikasi miliknya sebagai sudah dibaca dan tidak bisa mengakses milik orang lain.
     */
    public function test_ibu_hamil_dapat_menandai_notifikasi_dibaca_dan_terisolasi_dari_akun_lain(): void
    {
        $notifMilikSendiri = Notifikasi::create([
            'user_id' => $this->ibuHamil->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Hasil Baru',
            'pesan' => 'Detail pemeriksaan tersedia.',
            'is_read' => false,
        ]);

        $notifOrangLain = Notifikasi::create([
            'user_id' => $this->ibuHamilLain->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Notif Milik Ibu Lain',
            'pesan' => 'Detail rahasia.',
            'is_read' => false,
        ]);

        $this->actingAs($this->ibuHamil)
            ->post(route('notifikasi.baca', $notifMilikSendiri->id))
            ->assertRedirect();

        $this->assertTrue($notifMilikSendiri->fresh()->is_read);
        $this->assertNotNull($notifMilikSendiri->fresh()->read_at);

        $this->actingAs($this->ibuHamil)
            ->post(route('notifikasi.baca', $notifOrangLain->id))
            ->assertStatus(404);

        $this->assertFalse($notifOrangLain->fresh()->is_read);
    }
}
