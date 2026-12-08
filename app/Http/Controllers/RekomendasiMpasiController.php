<?php

namespace App\Http\Controllers;

use App\Models\InformasiNutrisi;
use App\Services\RekomendasiMpasiAnakService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RekomendasiMpasiController extends Controller
{
    public function __construct(
        protected RekomendasiMpasiAnakService $service
    ) {}

    /**
     * Tampilkan halaman rekomendasi MPASI dan gizi anak sesuai umur & status gizi terbaru (PBI-045).
     *
     * Acceptance Criteria:
     * 1. Rekomendasi menyesuaikan umur dan status gizi terbaru anak.
     * 2. Tiap rekomendasi memuat kandungan gizi dan saran penggunaan.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $anakId = $request->filled('anak_id') ? (int) $request->query('anak_id') : null;
        $filterKondisi = $request->filled('kondisi') ? trim((string) $request->query('kondisi')) : null;
        $searchTerm = $request->filled('q') ? trim((string) $request->query('q')) : null;

        $hasil = $this->service->getRekomendasiUntukAnak($user, $anakId, $filterKondisi, $searchTerm);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'has_anak' => $hasil['has_anak'],
                'anak' => $hasil['anak'],
                'riwayat_terbaru' => $hasil['riwayat_terbaru'],
                'profil_usia' => $hasil['profil_usia'],
                'profil_status_gizi' => $hasil['profil_status_gizi'],
                'rekomendasis' => $hasil['rekomendasis'],
            ]);
        }

        return view('DashboardPengguna.rekomendasi-mpasi.index', [
            'user' => $user,
            'hasil' => $hasil,
            'daftarKondisi' => InformasiNutrisi::DAFTAR_KONDISI,
            'filterKondisi' => $filterKondisi ?? '',
            'searchTerm' => $searchTerm ?? '',
        ]);
    }
}
