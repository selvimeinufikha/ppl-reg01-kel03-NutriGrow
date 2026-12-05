<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\FasilitasKesehatan;
use App\Services\HealthFacilityRecommendationService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class LayananKesehatanController extends Controller
{
    /**
     * Halaman Pencarian & Rekomendasi Layanan Kesehatan Terdekat (PBI-048).
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();
        Carbon::setLocale('id');

        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
        $namaKeluarga   = $user?->name ?: 'Keluarga NutriGrow';
        $faskesInfo     = 'Posyandu Mawar 1 & Puskesmas Sejahtera';

        $searchQ   = trim((string) $request->query('q', ''));
        $jenis     = trim((string) $request->query('jenis', ''));
        $anakId    = $request->query('anak_id');
        $kategori  = $request->query('kategori');

        $anakTerkait = null;
        if ($anakId) {
            $anakTerkait = Anak::where('user_id', $user->id)->find($anakId);
        }

        // Rekomendasi berbasis alamat profil pengguna
        $rekomendasiLokasi = HealthFacilityRecommendationService::getRekomendasi(
            $user?->alamat,
            $user?->kota,
            $user?->kecamatan
        );

        // Query database fasilitas kesehatan aktif (jika tabel tersedia)
        $fasilitasList = collect();
        if (Schema::hasTable('fasilitas_kesehatans')) {
            $query = FasilitasKesehatan::query()->where(function ($q) {
                $q->where('status', 'Aktif')->orWhereNull('status');
            });

            if ($searchQ !== '') {
                $query->where(function ($sub) use ($searchQ) {
                    $sub->where('nama_fasilitas', 'like', "%{$searchQ}%")
                        ->orWhere('alamat', 'like', "%{$searchQ}%")
                        ->orWhere('wilayah', 'like', "%{$searchQ}%")
                        ->orWhere('layanan_tambahan', 'like', "%{$searchQ}%");
                });
            }

            if ($jenis !== '' && in_array($jenis, ['puskesmas', 'posyandu', 'klinik', 'rumah_sakit'], true)) {
                $query->where('jenis', $jenis);
            }

            $fasilitasList = $query->orderBy('nama_fasilitas', 'asc')->get();
        }

        return view('DashboardPengguna.layanan-kesehatan', [
            'user'              => $user,
            'namaKeluarga'      => $namaKeluarga,
            'tanggalHariIni'    => $tanggalHariIni,
            'faskesInfo'        => $faskesInfo,
            'rekomendasiLokasi' => $rekomendasiLokasi,
            'fasilitasList'     => $fasilitasList,
            'searchQ'           => $searchQ,
            'jenis'             => $jenis,
            'anakTerkait'       => $anakTerkait,
            'kategoriRisiko'    => $kategori,
        ]);
    }
}
