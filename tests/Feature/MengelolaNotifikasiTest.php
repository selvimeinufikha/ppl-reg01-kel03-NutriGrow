<?php

namespace Tests\Feature;

use App\Models\Notifikasi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MengelolaNotifikasiTest extends TestCase
{
    use RefreshDatabase;

    private User $orangTua;
    private User $orangTuaLain;

    protected function setUp(): void
    {
        parent::setUp();

        $this->orangTua = User::factory()->create([
            'name' => 'Ibu Rina Kartika',
            'email' => 'rina.notif@gmail.com',
            'role' => 'user',
            'status' => 'active',
        ]);

        $this->orangTuaLain = User::factory()->create([
            'name' => 'Ibu Dewi',
            'email' => 'dewi.notif@gmail.com',
            'role' => 'user',
            'status' => 'active',
        ]);
    }

    /**
     * AC 1 & Technical Task 1, 2:
     * Daftar menampilkan status sudah dibaca dan belum dibaca.
     */
    public function test_daftar_notifikasi_menampilkan_status_sudah_dibaca_dan_belum_dibaca(): void
    {
        Notifikasi::create([
            'user_id' => $this->orangTua->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Notifikasi Baru Belum Dibaca',
            'pesan' => 'Ada hasil pemeriksaan terbaru.',
            'is_read' => false,
        ]);

        Notifikasi::create([
            'user_id' => $this->orangTua->id,
            'jenis' => Notifikasi::JENIS_EDUKASI_BARU,
            'judul' => 'Notifikasi Lama Sudah Dibaca',
            'pesan' => 'Artikel edukasi gizi anak.',
            'is_read' => true,
            'read_at' => now()->subHour(),
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('notifikasi.index'));

        $response->assertStatus(200);
        $response->assertSee('Notifikasi Baru Belum Dibaca');
        $response->assertSee('Notifikasi Lama Sudah Dibaca');
        $response->assertSee('Semua (2)');
        $response->assertSee('Belum Dibaca (1)');
        $response->assertSee('Sudah Dibaca (1)');
        $response->assertSee('Tandai Dibaca');
        $response->assertSee('Tandai Belum Dibaca');
    }

    /**
     * AC 2 & Technical Task 4:
     * Membuka notifikasi mengubah statusnya menjadi sudah dibaca.
     */
    public function test_membuka_notifikasi_mengubah_status_menjadi_sudah_dibaca(): void
    {
        $notifikasi = Notifikasi::create([
            'user_id' => $this->orangTua->id,
            'jenis' => Notifikasi::JENIS_RISIKO_STUNTING,
            'judul' => 'Peringatan Risiko Stunting: Zidan',
            'pesan' => 'Tinggi badan berada di bawah batas normal.',
            'is_read' => false,
            'read_at' => null,
        ]);

        $response = $this->actingAs($this->orangTua)->get(route('notifikasi.show', $notifikasi->id));

        $response->assertStatus(200);
        $response->assertSee('Peringatan Risiko Stunting: Zidan');
        $response->assertSee('Sudah Dibaca');

        $notifikasi->refresh();
        $this->assertTrue($notifikasi->is_read);
        $this->assertNotNull($notifikasi->read_at);
    }

    /**
     * Technical Task 3 & 4:
     * Pengguna dapat mengubah status notifikasi antara sudah dibaca dan belum dibaca serta menandai semua dibaca.
     */
    public function test_pengguna_dapat_mengubah_status_dibaca_dan_belum_dibaca(): void
    {
        $n1 = Notifikasi::create([
            'user_id' => $this->orangTua->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Notif Satu',
            'pesan' => 'Isi satu',
            'is_read' => false,
        ]);

        $n2 = Notifikasi::create([
            'user_id' => $this->orangTua->id,
            'jenis' => Notifikasi::JENIS_JADWAL_KONTROL,
            'judul' => 'Notif Dua',
            'pesan' => 'Isi dua',
            'is_read' => false,
        ]);

        // Tandai n1 dibaca
        $this->actingAs($this->orangTua)->post(route('notifikasi.baca', $n1->id))->assertRedirect();
        $this->assertTrue($n1->fresh()->is_read);

        // Kembalikan n1 ke belum dibaca
        $this->actingAs($this->orangTua)->post(route('notifikasi.belum-dibaca', $n1->id))->assertRedirect();
        $this->assertFalse($n1->fresh()->is_read);
        $this->assertNull($n1->fresh()->read_at);

        // Toggle n1 -> dibaca
        $this->actingAs($this->orangTua)->post(route('notifikasi.toggle', $n1->id))->assertRedirect();
        $this->assertTrue($n1->fresh()->is_read);

        // Tandai semua dibaca -> n2 ikut menjadi dibaca
        $this->actingAs($this->orangTua)->post(route('notifikasi.baca-semua'))->assertRedirect();
        $this->assertTrue($n1->fresh()->is_read);
        $this->assertTrue($n2->fresh()->is_read);
    }

    /**
     * AC 2 & Technical Task 5:
     * Jika belum ada notifikasi, tampil pesan notifikasi kosong.
     */
    public function test_tampil_pesan_notifikasi_kosong_ketika_belum_ada_notifikasi(): void
    {
        $response = $this->actingAs($this->orangTua)->get(route('notifikasi.index'));

        $response->assertStatus(200);
        $response->assertSee('Notifikasi masih kosong');
        $response->assertSee('Belum ada notifikasi untuk akun Anda.');
    }

    /**
     * Technical Task 1 & Isolasi:
     * Filter status/pencarian bekerja dan notifikasi akun lain tidak dapat dibuka.
     */
    public function test_filter_pencarian_notifikasi_dan_isolasi_akses_antar_pengguna(): void
    {
        Notifikasi::create([
            'user_id' => $this->orangTua->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Hasil Pemeriksaan Trimester 2',
            'pesan' => 'Tekanan darah normal.',
            'is_read' => false,
        ]);

        Notifikasi::create([
            'user_id' => $this->orangTua->id,
            'jenis' => Notifikasi::JENIS_EDUKASI_BARU,
            'judul' => 'Tips MPASI Bergizi',
            'pesan' => 'Menu harian balita.',
            'is_read' => true,
            'read_at' => now(),
        ]);

        $notifOrangLain = Notifikasi::create([
            'user_id' => $this->orangTuaLain->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Notifikasi Akun Lain',
            'pesan' => 'Rahasia.',
            'is_read' => false,
        ]);

        // Filter belum dibaca
        $unreadResp = $this->actingAs($this->orangTua)->get(route('notifikasi.index', ['status' => 'belum_dibaca']));
        $unreadResp->assertStatus(200);
        $unreadResp->assertSee('Hasil Pemeriksaan Trimester 2');
        $unreadResp->assertDontSee('Tips MPASI Bergizi');

        // Pencarian keyword
        $searchResp = $this->actingAs($this->orangTua)->get(route('notifikasi.index', ['q' => 'MPASI']));
        $searchResp->assertStatus(200);
        $searchResp->assertSee('Tips MPASI Bergizi');
        $searchResp->assertDontSee('Hasil Pemeriksaan Trimester 2');

        // Tidak dapat membuka notifikasi orang lain
        $this->actingAs($this->orangTua)
            ->get(route('notifikasi.show', $notifOrangLain->id))
            ->assertStatus(404);
        $this->assertFalse($notifOrangLain->fresh()->is_read);
    }
}
