<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\PengingatAnak;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use App\Services\PengingatAnakService;
use Carbon\Carbon;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReminderAnakTest extends TestCase
{
    use RefreshDatabase;

    protected User $ibuA;
    protected User $ibuB;
    protected User $nakes;
    protected Anak $anakA;

    protected function setUp(): void
    {
        parent::setUp();

        $this->ibuA = User::factory()->create([
            'name' => 'Ibu Mawar',
            'email' => 'mawar.anak@example.com',
            'role' => 'user',
        ]);

        $this->ibuB = User::factory()->create([
            'name' => 'Ibu Melati',
            'email' => 'melati.anak@example.com',
            'role' => 'user',
        ]);

        $this->nakes = User::factory()->create([
            'name' => 'Bidan Mei',
            'email' => 'mei.anak@posyandu.id',
            'role' => 'nakes',
            'faskes_name' => 'Posyandu Melati',
        ]);

        $this->anakA = Anak::create([
            'user_id' => $this->ibuA->id,
            'nama' => 'Adik Aisyah',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => '2025-12-01',
        ]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    public function test_pengingat_muncul_sesuai_tanggal_kontrol_anak_yang_diinput_tenaga_kesehatan(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 9, 0, 0));

        // 1. Nakes menginput pengukuran dengan jadwal kontrol Penimbangan & Imunisasi (H-2 pukul 08:30)
        $this->actingAs($this->nakes)->post(route('admin.pengukuran.store'), [
            'anak_id' => $this->anakA->id,
            'tanggal_pemeriksaan' => '2026-12-01',
            'berat_badan' => 9.2,
            'tinggi_badan' => 74.5,
            'catatan_klinis' => 'Siapkan buku KIA untuk imunisasi berikutnya.',
            'tgl_kontrol_berikutnya' => '2026-12-15',
            'waktu_kontrol_berikutnya' => '08:30',
            'jenis_layanan_berikutnya' => 'Penimbangan & Imunisasi',
            'rencana_imunisasi' => 'Campak / MR',
        ])->assertRedirect();

        $riwayat = RiwayatTumbuhKembang::firstOrFail();
        $this->assertEquals('2026-12-15', $riwayat->tgl_kontrol_berikutnya->format('Y-m-d'));

        $pengingat = PengingatAnak::where('riwayat_tumbuh_kembang_id', $riwayat->id)->firstOrFail();
        $this->assertEquals($this->ibuA->id, $pengingat->user_id);
        $this->assertEquals('2026-12-15', $pengingat->tgl_kontrol->format('Y-m-d'));
        $this->assertEquals('08:30', $pengingat->waktu_kontrol);
        $this->assertEquals(2, $pengingat->hari_sebelum); // Imunisasi dijadwalkan H-2
        $this->assertEquals('2026-12-13 08:30:00', $pengingat->scheduled_notify_at->format('Y-m-d H:i:s'));
        $this->assertEquals('terjadwal', $pengingat->status_pengiriman);

        // 2. Penimbangan saja (tanpa imunisasi) dijadwalkan H-1
        $service = app(PengingatAnakService::class);
        $this->assertSame(1, $service->tentukanHariSebelum('Penimbangan Posyandu', null));
        $this->assertSame(2, $service->tentukanHariSebelum('Penimbangan & Imunisasi', 'DPT-HB-Hib'));
    }

    public function test_ketepatan_waktu_pengiriman_paling_lambat_5_menit_dari_jadwal(): void
    {
        Carbon::setTestNow(Carbon::create(2026, 12, 1, 9, 0, 0));

        $riwayat = RiwayatTumbuhKembang::create([
            'anak_id' => $this->anakA->id,
            'nakes_id' => $this->nakes->id,
            'tanggal_pemeriksaan' => '2026-12-01',
            'usia_bulan' => 12,
            'berat_badan' => 9.2,
            'tinggi_badan' => 74.5,
            'status_pertumbuhan' => 'Pertumbuhan Baik & Normal',
            'status_type' => 'normal',
            'catatan_klinis' => 'Kontrol imunisasi MR.',
            'nama_nakes' => 'Bidan Mei',
            'faskes_pemeriksa' => 'Posyandu Melati',
            'tgl_kontrol_berikutnya' => '2026-12-15',
            'waktu_kontrol_berikutnya' => '08:30',
            'jenis_layanan_berikutnya' => 'Penimbangan & Imunisasi',
            'rencana_imunisasi' => 'Campak / MR',
        ]);

        $service = app(PengingatAnakService::class);
        $pengingat = $service->sinkronisasiUntukPengukuran($riwayat);
        $this->assertNotNull($pengingat);

        // A. Scheduler command pengingat:kirim-anak terdaftar berjalan setiap 5 menit (<= 5 menit SLA)
        $schedule = app(Schedule::class);
        $events = collect($schedule->events())->filter(
            fn ($event) => str_contains((string) $event->command, 'pengingat:kirim-anak')
        );
        $this->assertTrue($events->isNotEmpty(), 'Command pengingat:kirim-anak harus terdaftar di Laravel Schedule.');
        $this->assertEquals('*/5 * * * *', $events->first()->expression);

        // B. Sebelum jadwal pengiriman (13 Des pukul 08:29:00) -> belum terkirim
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 8, 29, 0));
        $this->assertSame(0, $service->kirimPengingatJatuhTempo());
        $this->assertEquals(0, $this->ibuA->notifications()->count());

        // C. Saat scheduler berjalan pada interval 5 menit berikutnya (13 Des pukul 08:33:00 = +3 menit dari 08:30)
        Carbon::setTestNow(Carbon::create(2026, 12, 13, 8, 33, 0));
        $this->artisan('pengingat:kirim-anak')->assertSuccessful();

        $pengingat->refresh();
        $this->assertEquals('terkirim', $pengingat->status_pengiriman);
        $this->assertNotNull($pengingat->terkirim_at);
        $this->assertLessThanOrEqual(300, $pengingat->delay_detik); // <= 5 menit (300 detik)
        $this->assertSame(180, $pengingat->delay_detik);
        $this->assertTrue($pengingat->tepatWaktuSla());
        $this->assertEquals(1, $this->ibuA->notifications()->count());

        // D. Tampilan frontend Reminder Pemeriksaan (terpadu) menampilkan tanggal kontrol, imunisasi, dan ketepatan waktu
        $page = $this->actingAs($this->ibuA)->get(route('reminder-pemeriksaan.index'));
        $page->assertOk();
        $page->assertSee('Adik Aisyah');
        $page->assertSee('Campak / MR');
        $page->assertSee('15 Desember 2026');
        $page->assertSee('08:30 WIB');
        $page->assertSee('Tepat waktu');

        // Dashboard pengguna juga menampilkan reminder anak aktif
        $dashboard = $this->actingAs($this->ibuA)->get(route('dashboard.pengguna'));
        $dashboard->assertOk();
        $dashboard->assertSee('Adik Aisyah');
        $dashboard->assertSee('08:30 WIB');

        // E. Pengguna lain tidak bisa mengakses atau mengubah pengingat anak milik Ibu A
        $pageIbuB = $this->actingAs($this->ibuB)->get(route('reminder-pemeriksaan.index'));
        $pageIbuB->assertOk();
        $pageIbuB->assertSee('Belum ada pengingat jadwal kontrol pemeriksaan kehamilan maupun penimbangan dan imunisasi anak.');
        $pageIbuB->assertDontSee('Adik Aisyah');

        $this->actingAs($this->ibuB)
            ->post(route('reminder-pemeriksaan.anak.baca', $pengingat->id))
            ->assertNotFound();

        $this->actingAs($this->ibuB)
            ->post(route('reminder-pemeriksaan.anak.selesai', $pengingat->id))
            ->assertNotFound();

        // F. Ibu A menandai dibaca & selesai kunjungan dari Reminder Pemeriksaan
        $this->actingAs($this->ibuA)
            ->post(route('reminder-pemeriksaan.anak.baca', $pengingat->id))
            ->assertRedirect(route('reminder-pemeriksaan.index'));
        $this->assertEquals('dibaca', $pengingat->fresh()->status_pengiriman);

        $this->actingAs($this->ibuA)
            ->post(route('reminder-pemeriksaan.anak.selesai', $pengingat->id))
            ->assertRedirect(route('reminder-pemeriksaan.index'));
        $this->assertEquals('selesai', $pengingat->fresh()->status_pengiriman);
    }
}
