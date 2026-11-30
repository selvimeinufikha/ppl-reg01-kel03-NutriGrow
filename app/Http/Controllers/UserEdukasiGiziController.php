<?php

namespace App\Http\Controllers;

use App\Models\Artikel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserEdukasiGiziController extends Controller
{
    /**
     * Menampilkan daftar artikel edukasi gizi untuk pengguna.
     * Acceptance Criteria:
     * 1. Daftar hanya memuat artikel berstatus terbit.
     * 2. Setiap artikel menampilkan judul, gambar sampul, dan kategori fase.
     * 3. Memastikan artikel draft tidak muncul pada daftar pengguna.
     */
    public function index(Request $request)
    {
        // Query hanya artikel yang berstatus terbit (draft otomatis tidak dimuat)
        $query = Artikel::where('status', 'terbit');

        $artikels = $query->orderBy('id', 'desc')->get();

        // Hitung total artikel per kategori fase untuk informasi kartu topik
        $totalTerbit = $artikels->count();
        $giziSeimbangCount = $artikels->where('category', 'gizi-seimbang')->count();
        $zatGiziCount = $artikels->where('category', 'zat-gizi')->count();
        $ibuHamilCount = $artikels->where('phase', 'hamil')->count();
        $anakCount = $artikels->where('phase', 'anak')->count();

        // Artikel pilihan utama (featured) jika ada artikel terbit
        $featuredArticle = $artikels->first();

        return view('DashboardPengguna.edukasi-gizi.index', compact(
            'artikels',
            'featuredArticle',
            'totalTerbit',
            'giziSeimbangCount',
            'zatGiziCount',
            'ibuHamilCount',
            'anakCount'
        ));
    }
}
