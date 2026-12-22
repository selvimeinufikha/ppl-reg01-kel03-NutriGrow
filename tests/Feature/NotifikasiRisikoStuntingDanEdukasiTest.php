<?php

namespace Tests\Feature;

use App\Models\Anak;
use App\Models\EdukasiGizi;
use App\Models\Notifikasi;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class NotifikasiRisikoStuntingDanEdukasiTest extends TestCase
{
    use RefreshDatabase;

    private User $nakes;
    private User $orangTua;

    protected function setUp(): void
    {
        parent::setUp();

        $this->nakes = User::factory()->create([
            'name' => 'Bidan Nurul Fitriah',
            'email' => 'bidan.stunting@puskesmas.go.id',
            'role' => 'nakes',
            'faskes_name' => 'Posyandu Mawar 1',
            'status' => 'active',
        ]);

        $this->orangTua = User::factory()->create([
            'name' => 'Ibu Rina Kartika',
            'email' => 'rina.balita@gmail.com',
            'role' => 'user',
            'status' => 'active',
        ]);
    }

    /**
     * AC 1, AC 2 & Technical Task 1, 2, 5:
     * Notifikasi dibuat otomatis (status belum dibaca), terhubung ke anak_id,
     * dan menyebut nama anak saat penilaian risiko mendeteksi stunting.
     */
    public function test_notifikasi_risiko_stunting_dibuat_saat_pengukuran_anak_mendeteksi_risiko(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Zidan Pratama',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::today()->subMonths(12)->format('Y-m-d'),
        ]);

        // TB 69.5 cm pada usia 12 bulan laki-laki (< -2 SD -> Pendek / Stunting)
        $response = $this->actingAs($this->nakes)->post(route('admin.pengukuran.store'), [
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => Carbon::today()->format('Y-m-d'),
            'berat_badan' => 9.6,
            'tinggi_badan' => 69.5,
            'lingkar_kepala' => 45.5,
            'catatan_klinis' => 'Tinggi badan berada di bawah -2 SD, perlu intervensi gizi.',
        ]);

        $response->assertRedirect(route('admin.pengukuran.index'));

        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->orangTua->id,
            'anak_id' => $anak->id,
            'jenis' => Notifikasi::JENIS_RISIKO_STUNTING,
            'is_read' => false,
        ]);

        $notif = Notifikasi::where('anak_id', $anak->id)
            ->where('jenis', Notifikasi::JENIS_RISIKO_STUNTING)
            ->first();

        $this->assertNotNull($notif);
        $this->assertFalse($notif->is_read);
        $this->assertStringContainsString('Zidan Pratama', $notif->judul);
        $this->assertStringContainsString('Zidan Pratama', $notif->pesan);
        $this->assertSame($anak->id, $notif->anak->id);
    }

    /**
     * Technical Task 1 & 2:
     * Jika pertumbuhan normal, notifikasi risiko stunting tidak dibuat.
     */
    public function test_tidak_membuat_notifikasi_risiko_stunting_jika_pertumbuhan_normal(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Raka Wijaya',
            'jenis_kelamin' => 'Laki-laki',
            'tanggal_lahir' => Carbon::today()->subMonths(12)->format('Y-m-d'),
        ]);

        // Median WHO 12 bulan laki-laki: BB 9.6 kg, TB 75.7 cm (Normal)
        $this->actingAs($this->nakes)->post(route('admin.pengukuran.store'), [
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => Carbon::today()->format('Y-m-d'),
            'berat_badan' => 9.6,
            'tinggi_badan' => 75.7,
            'lingkar_kepala' => 46.1,
        ])->assertRedirect(route('admin.pengukuran.index'));

        $this->assertDatabaseMissing('notifikasis', [
            'user_id' => $this->orangTua->id,
            'anak_id' => $anak->id,
            'jenis' => Notifikasi::JENIS_RISIKO_STUNTING,
        ]);
    }

    /**
     * AC 1, AC 2 & Technical Task 3, 5:
     * Notifikasi dibuat saat artikel edukasi baru terbit dan menyebut topik terkait.
     * Artikel berstatus draft tidak memicu notifikasi hingga diterbitkan.
     */
    public function test_notifikasi_edukasi_baru_dibuat_saat_artikel_terbit_dan_menyebut_topik(): void
    {
        // 1. Artikel langsung terbit
        $this->actingAs($this->nakes)->post(route('admin.edukasi.store'), [
            'title' => 'Cegah Stunting dengan Protein Hewani',
            'phase' => 'anak',
            'author' => 'dr. Siti Nurhaliza, Sp.A',
            'read_time' => '5 mnt baca',
            'status' => 'terbit',
            'summary' => 'Pentingnya telur, ikan, dan daging dalam MPASI untuk mencegah stunting.',
        ])->assertRedirect(route('admin.edukasi.index'));

        $artikelTerbit = EdukasiGizi::where('title', 'Cegah Stunting dengan Protein Hewani')->firstOrFail();

        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->orangTua->id,
            'edukasi_gizi_id' => $artikelTerbit->id,
            'jenis' => Notifikasi::JENIS_EDUKASI_BARU,
            'is_read' => false,
        ]);

        $notif = Notifikasi::where('edukasi_gizi_id', $artikelTerbit->id)->firstOrFail();
        $this->assertStringContainsString('Cegah Stunting dengan Protein Hewani', $notif->judul);
        $this->assertStringContainsString('Cegah Stunting dengan Protein Hewani', $notif->pesan);
        $this->assertSame($artikelTerbit->id, $notif->edukasiGizi->id);

        // 2. Artikel draft tidak memicu notifikasi
        $this->actingAs($this->nakes)->post(route('admin.edukasi.store'), [
            'title' => 'Panduan MPASI 6 Bulan Pertama',
            'phase' => 'anak',
            'author' => 'Bdn. Nurul',
            'read_time' => '4 mnt baca',
            'status' => 'draft',
            'summary' => 'Draft artikel MPASI.',
        ])->assertRedirect(route('admin.edukasi.index'));

        $artikelDraft = EdukasiGizi::where('title', 'Panduan MPASI 6 Bulan Pertama')->firstOrFail();

        $this->assertDatabaseMissing('notifikasis', [
            'edukasi_gizi_id' => $artikelDraft->id,
        ]);

        // 3. Saat draft diterbitkan via toggleStatus -> notifikasi langsung dibuat tanpa duplikasi
        $this->actingAs($this->nakes)
            ->post(route('admin.edukasi.toggle-status', $artikelDraft->id))
            ->assertRedirect(route('admin.edukasi.index'));

        $this->assertDatabaseHas('notifikasis', [
            'user_id' => $this->orangTua->id,
            'edukasi_gizi_id' => $artikelDraft->id,
            'jenis' => Notifikasi::JENIS_EDUKASI_BARU,
            'is_read' => false,
        ]);
    }

    /**
     * Technical Task 4 & 6:
     * Halaman notifikasi & dashboard menampilkan notifikasi risiko stunting dan edukasi baru
     * lengkap dengan anak/topik terkait serta filter kategori.
     */
    public function test_halaman_notifikasi_dan_dashboard_menampilkan_risiko_stunting_dan_edukasi_baru(): void
    {
        $anak = Anak::create([
            'user_id' => $this->orangTua->id,
            'nama' => 'Aisyah Putri',
            'jenis_kelamin' => 'Perempuan',
            'tanggal_lahir' => Carbon::today()->subMonths(12)->format('Y-m-d'),
        ]);

        // Pengukuran berisiko stunting (< -2 SD TB Perempuan 12 bln = 68.9 cm)
        $this->actingAs($this->nakes)->post(route('admin.pengukuran.store'), [
            'anak_id' => $anak->id,
            'tanggal_pemeriksaan' => Carbon::today()->format('Y-m-d'),
            'berat_badan' => 8.9,
            'tinggi_badan' => 67.0,
        ])->assertRedirect(route('admin.pengukuran.index'));

        // Artikel terbit
        $this->actingAs($this->nakes)->post(route('admin.edukasi.store'), [
            'title' => 'Pentingnya Imunisasi dan Gizi Seimbang',
            'phase' => 'anak',
            'author' => 'Kemenkes RI',
            'read_time' => '6 mnt baca',
            'status' => 'terbit',
            'summary' => 'Kombinasi imunisasi dan nutrisi cegah stunting.',
        ])->assertRedirect(route('admin.edukasi.index'));

        // Dashboard memuat bell notifikasi dengan jumlah belum dibaca, dan halaman notifikasi menampilkan keduanya
        $dash = $this->actingAs($this->orangTua)->get(route('dashboard.pengguna'));
        $dash->assertStatus(200);
        $dash->assertSee('Notifikasi Kesehatan');

        $notifList = $this->actingAs($this->orangTua)->get(route('notifikasi.index'));
        $notifList->assertStatus(200);
        $notifList->assertSee('Aisyah Putri');
        $notifList->assertSee('Pentingnya Imunisasi dan Gizi Seimbang');
        $notifList->assertSee('Belum Dibaca');

        // Filter halaman notifikasi: Risiko Stunting
        $risikoPage = $this->actingAs($this->orangTua)->get(route('notifikasi.index', [
            'jenis' => Notifikasi::JENIS_RISIKO_STUNTING,
        ]));
        $risikoPage->assertStatus(200);
        $risikoPage->assertSee('Anak: Aisyah Putri');
        $risikoPage->assertDontSee('Pentingnya Imunisasi dan Gizi Seimbang');

        // Filter halaman notifikasi: Edukasi Baru
        $edukasiPage = $this->actingAs($this->orangTua)->get(route('notifikasi.index', [
            'jenis' => Notifikasi::JENIS_EDUKASI_BARU,
        ]));
        $edukasiPage->assertStatus(200);
        $edukasiPage->assertSee('Topik: Pentingnya Imunisasi dan Gizi Seimbang');
        $edukasiPage->assertDontSee('Anak: Aisyah Putri');
    }
}
