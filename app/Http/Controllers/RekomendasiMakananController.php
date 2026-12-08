<?php

namespace App\Http\Controllers;

use App\Services\RekomendasiMakananPemeriksaanService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RekomendasiMakananController extends Controller
{
    public function __construct(
        protected RekomendasiMakananPemeriksaanService $service
    ) {}

    /**
     * Tampilkan rekomendasi makanan untuk ibu hamil berdasarkan hasil pemeriksaan terbaru (PBI-044).
     *
     * Acceptance Criteria:
     * 1. Rekomendasi mengacu pada hasil pemeriksaan kehamilan terbaru.
     * 2. Isi rekomendasi diambil dari data informasi nutrisi yang dikelola admin.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $filterKondisi = $request->filled('kondisi') ? trim((string) $request->query('kondisi')) : null;
        $searchTerm = $request->filled('q') ? trim((string) $request->query('q')) : null;

        $hasil = $this->service->getRekomendasiUntukIbu($user, $filterKondisi, $searchTerm);

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'has_pemeriksaan' => $hasil['has_pemeriksaan'],
                'pemeriksaan_terbaru' => $hasil['pemeriksaan'],
                'kondisi_terdeteksi' => $hasil['kondisi_terdeteksi'],
                'kebutuhan_nutrisi' => $hasil['kebutuhan_nutrisi'],
                'rekomendasi_makanan' => $hasil['rekomendasis'],
            ]);
        }

        return view('DashboardPengguna.rekomendasi-makanan.index', [
            'user' => $user,
            'hasil' => $hasil,
            'filterKondisi' => $filterKondisi ?? '',
            'searchTerm' => $searchTerm ?? '',
        ]);
    }
}
