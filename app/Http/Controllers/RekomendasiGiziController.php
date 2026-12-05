<?php

namespace App\Http\Controllers;

use App\Models\InformasiNutrisi;
use App\Services\RekomendasiGiziFaseService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RekomendasiGiziController extends Controller
{
    public function __construct(
        protected RekomendasiGiziFaseService $rekomendasiService
    ) {}

    /**
     * Tampilkan halaman rekomendasi asupan gizi berdasarkan subjek & fase (PBI-043).
     *
     * Acceptance Criteria:
     * 1. Sistem menampilkan rekomendasi sesuai fase atau usia subjek yang dipilih.
     * 2. Jika data belum cukup, sistem meminta pengguna melengkapi data terlebih dahulu.
     */
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        $subjekRingkasan = $this->rekomendasiService->ringkasanSemuaSubjek($user);

        $requestedSubjek = $request->query('subjek');
        $validSubjeks = array_keys(RekomendasiGiziFaseService::SUBJEK_LIST);
        $selectedSubjek = in_array($requestedSubjek, $validSubjeks, true) ? $requestedSubjek : null;

        $anakId = $request->filled('anak_id') ? (int) $request->query('anak_id') : null;
        $searchTerm = trim((string) $request->query('q', ''));
        $kondisiFilter = trim((string) $request->query('kondisi', ''));

        $hasil = null;
        if ($selectedSubjek !== null) {
            $hasil = $this->rekomendasiService->evaluasiSubjek($user, $selectedSubjek, $anakId, true);

            if ($hasil['data_lengkap'] && $hasil['rekomendasis']->isNotEmpty()) {
                if ($kondisiFilter !== '') {
                    $hasil['rekomendasis'] = $hasil['rekomendasis']
                        ->where('kategori_kondisi', $kondisiFilter)
                        ->values();
                }

                if ($searchTerm !== '') {
                    $needle = mb_strtolower($searchTerm);
                    $hasil['rekomendasis'] = $hasil['rekomendasis']->filter(function ($item) use ($needle) {
                        $text = mb_strtolower(
                            $item->nama_bahan_menu . ' ' .
                            $item->kandungan_gizi . ' ' .
                            $item->saran_penggunaan . ' ' .
                            ($item->deskripsi_manfaat ?? '')
                        );
                        return str_contains($text, $needle);
                    })->values();
                }
            }
        }

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'success' => true,
                'subjek_dipilih' => $selectedSubjek,
                'subjek_ringkasan' => $subjekRingkasan,
                'hasil' => $hasil,
            ]);
        }

        return view('DashboardPengguna.rekomendasi-gizi.index', [
            'user' => $user,
            'subjekRingkasan' => $subjekRingkasan,
            'selectedSubjek' => $selectedSubjek,
            'hasil' => $hasil,
            'daftarKondisi' => InformasiNutrisi::DAFTAR_KONDISI,
            'searchTerm' => $searchTerm,
            'kondisiFilter' => $kondisiFilter,
        ]);
    }
}
