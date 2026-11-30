<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use Illuminate\Http\Request;

class UserEdukasiGiziController extends Controller
{
    /**
     * Menampilkan daftar artikel edukasi gizi untuk pengguna dengan fitur pencarian dan filter.
     * Acceptance Criteria (PBI-049 & PBI-050):
     * 1. Daftar hanya memuat artikel berstatus terbit.
     * 2. Setiap artikel menampilkan judul, gambar sampul, dan kategori fase.
     * 3. Pencarian judul dan filter fase (pra-hamil, hamil, anak) dapat digabung.
     * 4. Hasil kosong menampilkan pesan data tidak ditemukan.
     */
    public function index(Request $request)
    {
        $searchQuery = trim($request->query('q', ''));
        $filterPhase = trim($request->query('fase', ''));

        // Query dasar: HANYA artikel yang berstatus 'terbit'
        $query = Artikel::where('status', 'terbit');

        // Filter pencarian berdasarkan judul atau ringkasan/konten
        if (!empty($searchQuery)) {
            $query->where(function ($q) use ($searchQuery) {
                $q->where('title', 'like', "%{$searchQuery}%")
                  ->orWhere('full_title', 'like', "%{$searchQuery}%")
                  ->orWhere('summary', 'like', "%{$searchQuery}%");
            });
        }

        // Filter kategori fase (pra-hamil, hamil, anak)
        if (!empty($filterPhase)) {
            $query->where('phase', $filterPhase);
        }

        $artikels = $query->orderBy('id', 'desc')->get();

        // Hitung statistik untuk kategori artikel terbit secara keseluruhan
        $allTerbit = Artikel::where('status', 'terbit')->get();
        $totalTerbit = $allTerbit->count();
        $giziSeimbangCount = $allTerbit->where('category', 'gizi-seimbang')->count();
        $zatGiziCount = $allTerbit->where('category', 'zat-gizi')->count();
        $ibuHamilCount = $allTerbit->where('phase', 'hamil')->count();
        $anakCount = $allTerbit->where('phase', 'anak')->count();

        // Artikel pilihan utama (featured): dari hasil query jika tidak memfilter, atau dari koleksi terbit
        $featuredArticle = empty($searchQuery) && empty($filterPhase) ? $allTerbit->first() : null;

        $isFiltered = !empty($searchQuery) || !empty($filterPhase);

        return view('DashboardPengguna.edukasi-gizi.index', compact(
            'artikels',
            'featuredArticle',
            'searchQuery',
            'filterPhase',
            'isFiltered',
            'totalTerbit',
            'giziSeimbangCount',
            'zatGiziCount',
            'ibuHamilCount',
            'anakCount'
        ));
    }
}
