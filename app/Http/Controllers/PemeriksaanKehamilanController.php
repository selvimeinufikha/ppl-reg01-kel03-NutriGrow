<?php

namespace App\Http\Controllers;

use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Services\PregnancyCalculatorService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PemeriksaanKehamilanController extends Controller
{
    /**
     * Menampilkan halaman daftar Riwayat Pemeriksaan Kehamilan milik pengguna yang sedang login.
     * Mode Pengguna: Akses Baca (Read-Only), diurutkan berdasarkan tanggal pemeriksaan terbaru.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $userName = $user ? $user->name : 'Pengguna';
        $userIdLabel = $user ? 'NGW-' . str_pad($user->id, 5, '0', STR_PAD_LEFT) . '-JKT' : '-';

        // 1. Ambil seluruh catatan pemeriksaan milik akun pengguna ini saja (strict user_id scope)
        $baseQuery = PemeriksaanKehamilan::with(['kehamilan', 'nakes'])
            ->where('user_id', $user->id);

        $totalKeseluruhan = (clone $baseQuery)->count();

        // Data ringkasan terbaru milik pengguna sendiri
        $pemeriksaanTerakhir = (clone $baseQuery)
            ->orderBy('tgl_periksa', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        $kehamilanAktif = Kehamilan::where('user_id', $user->id)
            ->where('status', 'berlangsung')
            ->latest('id')
            ->first();

        // 2. Opsi periode bulan dari riwayat milik pengguna sendiri
        $allDates = (clone $baseQuery)
            ->orderBy('tgl_periksa', 'desc')
            ->pluck('tgl_periksa');

        $bulanOptions = $allDates
            ->filter()
            ->map(function ($tgl) {
                $c = Carbon::parse($tgl);
                return [
                    'val' => $c->format('Y-m'),
                    'label' => $c->translatedFormat('F Y'),
                ];
            })
            ->unique('val')
            ->values();

        // 3. Terapkan filter pencarian, periode, trimester, dan pengurutan tanggal
        $filteredQuery = (clone $baseQuery);

        $search = trim((string) $request->input('search', ''));
        if ($search !== '') {
            $filteredQuery->where(function ($q) use ($search) {
                $q->where('faskes_pemeriksa', 'like', "%{$search}%")
                    ->orWhere('catatan_klinis', 'like', "%{$search}%")
                    ->orWhere('kesimpulan_risiko', 'like', "%{$search}%")
                    ->orWhereHas('nakes', function ($qn) use ($search) {
                        $qn->where('name', 'like', "%{$search}%")
                            ->orWhere('faskes_name', 'like', "%{$search}%");
                    });
            });
        }

        $periodeFilter = (string) $request->input('periode', 'all');
        if ($periodeFilter !== 'all' && preg_match('/^\d{4}-\d{2}$/', $periodeFilter)) {
            [$yr, $mo] = explode('-', $periodeFilter);
            $filteredQuery->whereYear('tgl_periksa', (int) $yr)
                ->whereMonth('tgl_periksa', (int) $mo);
        }

        $trimesterFilter = (string) $request->input('trimester', 'all');
        if (in_array($trimesterFilter, ['1', '2', '3'], true)) {
            $filteredQuery->where('trimester', (int) $trimesterFilter);
        }

        $sortOrder = strtolower((string) $request->input('sort', 'desc')) === 'asc' ? 'asc' : 'desc';

        $riwayats = $filteredQuery
            ->orderBy('tgl_periksa', $sortOrder)
            ->orderBy('id', $sortOrder)
            ->paginate(10)
            ->withQueryString()
            ->through(function (PemeriksaanKehamilan $item) {
                $tglPeriksa = $item->tgl_periksa ? Carbon::parse($item->tgl_periksa) : null;
                $tglKontrol = $item->tgl_kontrol_berikutnya ? Carbon::parse($item->tgl_kontrol_berikutnya) : null;

                $item->setAttribute('tgl_periksa_formatted', $tglPeriksa ? $tglPeriksa->translatedFormat('d F Y') : '-');
                $item->setAttribute('tgl_kontrol_formatted', $tglKontrol ? $tglKontrol->translatedFormat('d F Y') : null);
                $item->setAttribute('faskes_label', $item->faskes_label);
                $item->setAttribute('pemeriksa_label', $item->nakes?->name ?? 'Tenaga Kesehatan');
                $item->setAttribute('ringkasan_klinis', $this->buildRingkasanKlinis($item));

                return $item;
            });

        $totalDitampilkan = $riwayats->total();

        // 4. Susun 4 Kartu Ringkasan Metrik
        $usiaKehamilanNilai = '-';
        $usiaKehamilanSub = 'Belum ada data';
        $heroTrimesterBadge = null;

        if ($pemeriksaanTerakhir) {
            $mgg = (int) $pemeriksaanTerakhir->usia_gestasi_minggu;
            $usiaKehamilanNilai = "{$mgg} Minggu";
            $triNum = (int) $pemeriksaanTerakhir->trimester;
            $usiaKehamilanSub = "Trimester {$triNum}";
            $heroTrimesterBadge = "Trimester {$triNum}";
        } elseif ($kehamilanAktif && $kehamilanAktif->hpht) {
            $calc = PregnancyCalculatorService::hitungLengkap($kehamilanAktif->hpht);
            $usiaKehamilanNilai = "{$calc['usia_minggu']} Minggu {$calc['usia_hari']} Hari";
            $usiaKehamilanSub = $calc['trimester']['label'] ?? ('Trimester ' . ($calc['trimester']['nomor'] ?? 1));
            $heroTrimesterBadge = 'Trimester ' . ($calc['trimester']['nomor'] ?? 1);
        }

        $kontrolDateFormatted = '-';
        $kontrolCountdownLabel = 'Belum dijadwalkan';
        if ($pemeriksaanTerakhir && $pemeriksaanTerakhir->tgl_kontrol_berikutnya) {
            $kontrolDate = Carbon::parse($pemeriksaanTerakhir->tgl_kontrol_berikutnya)->startOfDay();
            $kontrolDateFormatted = $kontrolDate->translatedFormat('d F Y');
            $diffDays = (int) Carbon::now()->startOfDay()->diffInDays($kontrolDate, false);
            if ($diffDays > 0) {
                $kontrolCountdownLabel = $diffDays >= 7
                    ? strtoupper((int) round($diffDays / 7) . ' MINGGU LAGI')
                    : strtoupper("{$diffDays} HARI LAGI");
            } elseif ($diffDays === 0) {
                $kontrolCountdownLabel = 'HARI INI';
            } else {
                $kontrolCountdownLabel = 'SUDAH LEWAT';
            }
        }

        $summary = [
            'total_sesi' => $totalKeseluruhan,
            'terakhir_tanggal' => $pemeriksaanTerakhir && $pemeriksaanTerakhir->tgl_periksa
                ? Carbon::parse($pemeriksaanTerakhir->tgl_periksa)->translatedFormat('d F Y')
                : '-',
            'terakhir_faskes' => $pemeriksaanTerakhir ? $pemeriksaanTerakhir->faskes_label : 'Belum tercatat',
            'usia_kehamilan_nilai' => $usiaKehamilanNilai,
            'usia_kehamilan_sub' => $usiaKehamilanSub,
            'hero_trimester_badge' => $heroTrimesterBadge,
            'kontrol_tanggal' => $kontrolDateFormatted,
            'kontrol_countdown' => $kontrolCountdownLabel,
        ];

        return view('DashboardPengguna.pemeriksaan-kehamilan.index', compact(
            'user',
            'userName',
            'userIdLabel',
            'tanggalHariIni',
            'riwayats',
            'totalKeseluruhan',
            'totalDitampilkan',
            'summary',
            'bulanOptions',
            'search',
            'periodeFilter',
            'trimesterFilter',
            'sortOrder'
        ));
    }

    /**
     * Menampilkan halaman Detail Hasil Pemeriksaan Kehamilan milik pengguna sendiri.
     * URL: GET /pemeriksaan-kehamilan/{id}
     */
    public function show(int $id): View|JsonResponse
    {
        $user = Auth::user();
        Carbon::setLocale('id');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
        $userName = $user ? $user->name : 'Pengguna';

        // Query detail pemeriksaan berdasarkan ID dan milik akun pengguna sendiri
        $pemeriksaan = PemeriksaanKehamilan::with(['kehamilan', 'ibu', 'nakes'])
            ->where('user_id', $user->id)
            ->findOrFail($id);

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $pemeriksaan,
            ]);
        }

        $lilaRisk = $pemeriksaan->lila_risk;
        $hbRisk = $pemeriksaan->hb_risk;
        $statusTd = $pemeriksaan->status_tekanan_darah;

        $isHipertensi = $statusTd === 'hipertensi';
        $isPraHipertensi = $statusTd === 'pra_hipertensi';

        // Kumpulkan penanda risiko klinis yang terdeteksi
        $penandaRisiko = [];
        if (!empty($lilaRisk['is_kek'])) {
            $penandaRisiko[] = [
                'kode' => 'kek',
                'judul' => $lilaRisk['kategori'] ?? 'Risiko KEK',
                'parameter' => 'LiLA ' . number_format((float) $pemeriksaan->lila, 1) . ' cm (< 23.5 cm)',
                'tingkat' => ($lilaRisk['status'] ?? '') === 'kek_berat' ? 'tinggi' : 'sedang',
                'rekomendasi' => $lilaRisk['rekomendasi'] ?? 'Perlu intervensi gizi & PMT pemulihan.',
            ];
        }
        if (!empty($hbRisk['is_anemia'])) {
            $threshold = number_format((float) ($hbRisk['threshold'] ?? 11.0), 1);
            $penandaRisiko[] = [
                'kode' => 'anemia',
                'judul' => $hbRisk['kategori'] ?? 'Anemia',
                'parameter' => 'Hemoglobin (Hb) ' . number_format((float) $pemeriksaan->hb, 1) . " g/dL (< {$threshold} g/dL)",
                'tingkat' => ($hbRisk['status'] ?? '') === 'anemia_berat' ? 'tinggi' : 'sedang',
                'rekomendasi' => $hbRisk['rekomendasi'] ?? 'Konsumsi rutin Tablet Tambah Darah (TTD).',
            ];
        }
        if ($isHipertensi) {
            $penandaRisiko[] = [
                'kode' => 'hipertensi',
                'judul' => 'Hipertensi Gestasional',
                'parameter' => 'Tekanan Darah ' . ($pemeriksaan->tekanan_darah ?: '-') . ' mmHg (≥ 140/90 mmHg)',
                'tingkat' => 'tinggi',
                'rekomendasi' => 'Segera konsultasikan dengan dokter Sp.OG / bidan untuk evaluasi tekanan darah dan proteinuria.',
            ];
        } elseif ($isPraHipertensi) {
            $penandaRisiko[] = [
                'kode' => 'pra_hipertensi',
                'judul' => 'Waspada Pra-Hipertensi',
                'parameter' => 'Tekanan Darah ' . ($pemeriksaan->tekanan_darah ?: '-') . ' mmHg',
                'tingkat' => 'peringatan',
                'rekomendasi' => 'Istirahat cukup, batasi makanan tinggi garam, dan pantau tekanan darah secara berkala.',
            ];
        }

        $tglPeriksaFormatted = $pemeriksaan->tgl_periksa
            ? Carbon::parse($pemeriksaan->tgl_periksa)->translatedFormat('d F Y')
            : '-';
        $tglKontrolFormatted = $pemeriksaan->tgl_kontrol_berikutnya
            ? Carbon::parse($pemeriksaan->tgl_kontrol_berikutnya)->translatedFormat('d F Y')
            : null;

        $faskesLabel = $pemeriksaan->faskes_label;
        $pemeriksaLabel = $pemeriksaan->nakes?->name ?? 'Tenaga Kesehatan';

        return view('DashboardPengguna.pemeriksaan-kehamilan.detail', compact(
            'user',
            'userName',
            'tanggalHariIni',
            'pemeriksaan',
            'lilaRisk',
            'hbRisk',
            'statusTd',
            'isHipertensi',
            'isPraHipertensi',
            'penandaRisiko',
            'tglPeriksaFormatted',
            'tglKontrolFormatted',
            'faskesLabel',
            'pemeriksaLabel'
        ));
    }

    /**
     * Tolak seluruh percobaan penambahan, pengubahan, atau penghapusan data pemeriksaan oleh pengguna biasa.
     * Hanya tenaga kesehatan yang berwenang yang dapat mengubah data pemeriksaan.
     */
    public function denyModification(Request $request): JsonResponse
    {
        $message = 'Akses ditolak. Akun pengguna hanya memiliki akses baca dan tidak berwenang mengubah data pemeriksaan kehamilan.';

        if ($request->wantsJson() || $request->expectsJson() || $request->ajax()) {
            return response()->json([
                'success' => false,
                'message' => $message,
            ], 403);
        }

        abort(403, $message);
    }

    /**
     * Format ringkasan temuan klinis yang mudah dibaca oleh ibu hamil.
     */
    private function buildRingkasanKlinis(PemeriksaanKehamilan $item): string
    {
        $parts = [];
        if ($item->berat_badan !== null) {
            $parts[] = 'BB ' . number_format((float) $item->berat_badan, 1) . ' kg';
        }
        if (!empty($item->tekanan_darah)) {
            $parts[] = 'TD ' . $item->tekanan_darah . ' mmHg';
        }
        if ($item->lila !== null) {
            $parts[] = 'LiLA ' . number_format((float) $item->lila, 1) . ' cm';
        }
        if ($item->hb !== null) {
            $parts[] = 'Hb ' . number_format((float) $item->hb, 1) . ' g/dL';
        }
        if ($item->tfu !== null) {
            $parts[] = 'TFU ' . number_format((float) $item->tfu, 1) . ' cm';
        }
        if ($item->djj !== null) {
            $parts[] = 'DJJ ' . $item->djj . ' bpm';
        }

        $status = $item->kesimpulan_risiko ?: 'Normal';
        $parts[] = 'Kondisi: ' . $status;

        return implode(' • ', $parts);
    }
}
