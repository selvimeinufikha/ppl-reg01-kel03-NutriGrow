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
        $praHamilCount = $allTerbit->where('phase', 'pra-hamil')->count();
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
            'praHamilCount',
            'ibuHamilCount',
            'anakCount'
        ));
    }

    /**
     * Membaca detail artikel edukasi gizi.
     * Acceptance Criteria (PBI-051):
     * 1. Halaman artikel menampilkan judul, isi lengkap, dan gambar sampul.
     * 2. Artikel draft tidak dapat dibuka oleh pengguna (hanya terbit yang diizinkan).
     */
    public function show($id)
    {
        // Cari artikel berdasarkan ID
        $artikel = Artikel::find($id);

        // Jika tidak ditemukan atau berstatus draft, blokir akses pengguna
        if (!$artikel || $artikel->status !== 'terbit') {
            return redirect()->route('edukasi-gizi.index')->with('error', 'Artikel tidak ditemukan atau belum diterbitkan untuk publik.');
        }

        // Tingkatkan jumlah pembaca (views)
        $artikel->increment('views');

        // Ambil artikel terkait lainnya yang juga berstatus terbit
        $relatedArtikels = Artikel::where('status', 'terbit')
            ->where('id', '!=', $artikel->id)
            ->where(function ($q) use ($artikel) {
                $q->where('phase', $artikel->phase)
                  ->orWhere('category', $artikel->category);
            })
            ->take(3)
            ->get();

        return view('DashboardPengguna.edukasi-gizi.show', compact('artikel', 'relatedArtikels'));
    }
}
