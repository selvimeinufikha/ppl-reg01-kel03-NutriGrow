<?php

namespace Tests\Feature;

use App\Models\InformasiNutrisi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminInformasiNutrisiTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_melihat_tombol_tambah_tanpa_banner_info_dan_tersinkron_ke_pengguna(): void
    {
        $superadmin = User::factory()->create([
            'name' => 'Selvi',
            'email' => 'selvi@nutrigrow.id',
            'role' => 'superadmin',
            'status' => 'active',
        ]);

        $pengguna = User::factory()->create([
            'name' => 'Ibu Mawar',
            'email' => 'mawar@nutrigrow.id',
            'role' => 'user',
            'status' => 'active',
        ]);

        // 1. Admin halaman Data Informasi Nutrisi tanpa banner Master Data Pangan & tombol Tambah tampil
        $adminIndex = $this->actingAs($superadmin)->get(route('admin.informasi-nutrisi.index'));
        $adminIndex->assertStatus(200);
        $adminIndex->assertDontSee('Terhubung dengan Rekomendasi Nutrisi Pengguna');
        $adminIndex->assertDontSee('Master Data Pangan');
        $adminIndex->assertSee('Tambah Informasi Nutrisi');

        // 2. Superadmin menambahkan Informasi Nutrisi baru
        $respStore = $this->actingAs($superadmin)->post(route('admin.informasi-nutrisi.store'), [
            'nama_bahan_menu' => 'Ikan Bandeng Presto & Bayam Hijau',
            'kategori_fase' => 'Masa Kehamilan',
            'kategori_kondisi' => 'Makanan Bergizi',
            'kandungan_gizi' => 'Kalsium 350mg, Protein 20g, Zat Besi',
            'saran_penggunaan' => 'Konsumsi 1 potong bandeng lunak bersama sayur bening bayam.',
            'deskripsi_manfaat' => 'Mendukung pembentukan tulang janin dan mencegah anemia ibu hamil.',
        ]);

        $respStore->assertRedirect(route('admin.informasi-nutrisi.index'));
        $respStore->assertSessionHas('success');

        $this->assertDatabaseHas('informasi_nutrisis', [
            'nama_bahan_menu' => 'Ikan Bandeng Presto & Bayam Hijau',
            'kategori_fase' => 'Masa Kehamilan',
            'foto' => '/images/nutrisi/porsi-isi-piringku.jpg',
        ]);

        // 3. Langsung muncul di halaman Rekomendasi Nutrisi portal Pengguna
        $userNutrisi = $this->actingAs($pengguna)->get(route('informasi-nutrisi.index'));
        $userNutrisi->assertStatus(200);
        $userNutrisi->assertSee('Ikan Bandeng Presto & Bayam Hijau');
        $userNutrisi->assertSee('Kalsium 350mg, Protein 20g, Zat Besi');
    }
}
