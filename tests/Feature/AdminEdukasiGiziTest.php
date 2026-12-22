<?php

namespace Tests\Feature;

use App\Models\Artikel;
use App\Models\EdukasiGizi;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminEdukasiGiziTest extends TestCase
{
    use RefreshDatabase;

    public function test_superadmin_dan_admin_melihat_tombol_tambah_edukasi_gizi_dan_dapat_menambah_artikel(): void
    {
        $superadmin = User::factory()->create([
            'name' => 'Selvi',
            'email' => 'selvi@nutrigrow.id',
            'role' => 'superadmin',
            'status' => 'active',
        ]);

        $respGet = $this->actingAs($superadmin)->get(route('admin.edukasi.index'));
        $respGet->assertStatus(200);
        $respGet->assertSee('Pratinjau Portal Edukasi Pengguna');
        $respGet->assertSee('Tambah Edukasi Gizi');

        $respPost = $this->actingAs($superadmin)->post(route('admin.edukasi.store'), [
            'title' => 'Pentingnya Protein Hewani untuk Cegah Stunting',
            'phase' => 'anak',
            'author' => 'Selvi',
            'read_time' => '5 mnt baca',
            'status' => 'terbit',
            'summary' => 'Protein hewani mengandung asam amino esensial lengkap untuk pertumbuhan optimal balita.',
        ]);

        $respPost->assertRedirect(route('admin.edukasi.index'));
        $respPost->assertSessionHas('success');

        $this->assertDatabaseHas('edukasi_gizis', [
            'title' => 'Pentingnya Protein Hewani untuk Cegah Stunting',
            'phase' => 'anak',
            'status' => 'terbit',
        ]);

        $this->assertDatabaseHas('artikels', [
            'title' => 'Pentingnya Protein Hewani untuk Cegah Stunting',
            'phase' => 'anak',
            'status' => 'terbit',
        ]);
    }
}
