<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\Kehamilan;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use App\Services\PregnancyCalculatorService;
use App\Services\StuntingRiskCalculator;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class AdminDashboardController extends Controller
{
    /**
     * Tampilkan Dashboard Khusus Admin & Tenaga Kesehatan (Faskes) secara real-time.
     * URL: /admin/dashboard
     */
    public function index()
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Silakan masuk ke Portal Admin & Tenaga Kesehatan untuk mengakses Dashboard.',
            ]);
        }

        /** @var User $user */
        $user = Auth::user();

        if (method_exists($user, 'isStaffOrAdmin') && !$user->isStaffOrAdmin()) {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Akses ditolak. Halaman ini khusus untuk Admin & Petugas Faskes.',
            ]);
        }

        if (($user->status ?? 'active') === 'inactive') {
            Auth::logout();
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Akun Anda dinonaktifkan oleh Administrator. Akses ke sistem ditangguhkan.',
            ]);
        }

        $adminName = $user->name;
        $adminEmail = $user->email;
        $adminRole = $user->role_label ?? 'Administrator';
        $faskesName = $user->faskes_name ?: 'Puskesmas / Posyandu Terdaftar';
        $nipStr = $user->nip_str ?: '-';

        Carbon::setLocale('id');
        $now = Carbon::now();
        $tanggalHariIni = $now->translatedFormat('l, j F Y');

        // 1. Statistik Real-time Pengguna, Kehamilan, Anak, & Risiko Stunting
        $totalPengguna = User::where('role', 'user')->count();
        $penggunaAktif = User::where('role', 'user')->where(fn ($q) => $q->whereNull('status')->orWhere('status', 'active'))->count();
        $penggunaTerverifikasi = Schema::hasColumn('users', 'verified_at')
            ? User::where('role', 'user')->whereNotNull('verified_at')->count()
            : 0;

        $kehamilanBerlangsung = Schema::hasTable('kehamilans')
            ? Kehamilan::where('status', 'berlangsung')->get()
            : collect();
        $ibuHamilAktif = $kehamilanBerlangsung->count();
        $trimester3Count = $kehamilanBerlangsung->filter(function ($k) {
            if (!$k->hpht) {
                return false;
            }
            $calc = PregnancyCalculatorService::hitungLengkap($k->hpht);
            return ($calc['trimester']['nomor'] ?? 0) === 3;
        })->count();

        $allPemeriksaan = Schema::hasTable('pemeriksaan_kehamilans')
            ? PemeriksaanKehamilan::with(['user', 'kehamilan', 'nakes'])
                ->orderByDesc('tgl_periksa')
                ->orderByDesc('id')
                ->get()
            : collect();
        $ancTerdataCount = $allPemeriksaan->pluck('kehamilan_id')->filter()->unique()->count();

        $anaks = Schema::hasTable('anaks')
            ? Anak::with(['kehamilan', 'riwayatTumbuhKembang' => fn ($q) => $q->orderByDesc('tanggal_pemeriksaan')->orderByDesc('id')])
                ->get()
            : collect();

        $balitaList = $anaks->filter(fn (Anak $a) => $a->usia_bulan < 60);
        $totalBalita = $balitaList->count();
        $badutaCount = $balitaList->filter(fn (Anak $a) => $a->usia_bulan <= 23)->count();
        $anakTerukur = $balitaList->filter(fn (Anak $a) => $a->riwayatTumbuhKembang->isNotEmpty())->count();

        // Evaluasi risiko & klasifikasi WHO berdasarkan pengukuran terakhir per anak
        $giziBuckets = [
            'baik' => 0,
            'risiko_kurang' => 0,
            'buruk_wasting' => 0,
            'lebih' => 0,
        ];
        $stuntingTinggiCount = 0;
        $tbURendahCount = 0;
        $weightFalteringCount = 0;

        foreach ($anaks as $anak) {
            $riwayats = $anak->riwayatTumbuhKembang;
            if ($riwayats->isEmpty()) {
                continue;
            }

            /** @var RiwayatTumbuhKembang $latest */
            $latest = $riwayats->first();
            $evaluasi = StuntingRiskCalculator::evaluasiRisiko($anak, $riwayats);
            if (($evaluasi['kategori_key'] ?? '') === StuntingRiskCalculator::KATEGORI_RISIKO_TINGGI) {
                $stuntingTinggiCount++;
            }

            if ($latest->z_score_tb_u !== null && (float) $latest->z_score_tb_u < -2.0) {
                $tbURendahCount++;
            }
            if ($latest->z_score_bb_u !== null && (float) $latest->z_score_bb_u < -2.0) {
                $weightFalteringCount++;
            }

            if ($anak->usia_bulan < 60) {
                $statusText = strtolower((string) ($latest->status_pertumbuhan ?? ''));
                $statusType = strtolower((string) ($latest->status_type ?? ''));

                if (str_contains($statusText, 'lebih') || str_contains($statusText, 'gemuk') || str_contains($statusText, 'obesitas') || str_contains($statusText, 'overweight')) {
                    $giziBuckets['lebih']++;
                } elseif ($statusType === 'danger' || str_contains($statusText, 'buruk') || str_contains($statusText, 'stunting') || str_contains($statusText, 'sangat pendek') || str_contains($statusText, 'wasting') || str_contains($statusText, 'gizi kurang')) {
                    $giziBuckets['buruk_wasting']++;
                } elseif ($statusType === 'warning' || str_contains($statusText, 'risiko') || str_contains($statusText, 'pendek') || str_contains($statusText, 'kurang') || str_contains($statusText, 'waspada')) {
                    $giziBuckets['risiko_kurang']++;
                } else {
                    $giziBuckets['baik']++;
                }
            }
        }

        $bblrCount = $anaks->filter(fn (Anak $a) => $a->berat_lahir !== null && (float) $a->berat_lahir < 2.5)->count();

        // Hitung KEK Ibu Hamil dari pemeriksaan terbaru masing-masing kehamilan/ibu
        $latestPregByKey = $allPemeriksaan->unique(fn ($p) => $p->kehamilan_id ?: ('u-' . $p->user_id));
        $kekIbuCount = $latestPregByKey->filter(fn ($p) => $p->lila !== null && (float) $p->lila > 0 && (float) $p->lila < 23.5)->count();

        $prevalensiStunting = $anakTerukur > 0 ? round(($stuntingTinggiCount / $anakTerukur) * 100, 1) : 0;

        $statistics = [
            'total_pengguna' => [
                'val' => number_format($totalPengguna, 0, ',', '.'),
                'label' => 'Akun Keluarga',
                'badge' => $totalPengguna > 0 ? 'Aktif: ' . number_format($penggunaAktif, 0, ',', '.') : 'Belum ada',
                'subtext' => number_format($penggunaTerverifikasi, 0, ',', '.') . ' terverifikasi faskes',
            ],
            'ibu_hamil' => [
                'val' => number_format($ibuHamilAktif, 0, ',', '.'),
                'label' => 'Ibu Hamil Aktif',
                'badge' => 'Sudah ANC: ' . number_format($ancTerdataCount, 0, ',', '.'),
                'subtext' => number_format($trimester3Count, 0, ',', '.') . ' Ibu Hamil di Trimester 3',
            ],
            'balita' => [
                'val' => number_format($totalBalita, 0, ',', '.'),
                'label' => 'Anak Usia 0-59 Bln',
                'badge' => 'Sudah Diukur: ' . number_format($anakTerukur, 0, ',', '.'),
                'subtext' => number_format($badutaCount, 0, ',', '.') . ' Baduta (0-23 Bulan)',
            ],
            'berisiko_stunting' => [
                'val' => number_format($stuntingTinggiCount, 0, ',', '.'),
                'label' => 'Risiko Tinggi',
                'badge' => $stuntingTinggiCount > 0 ? 'Perlu Intervensi Segera' : 'Pantauan Terkendali',
                'subtext' => "Prevalensi: {$prevalensiStunting}% dari anak terukur",
            ],
        ];

        // 2. Sebaran Status Gizi Balita WHO (Donut Data + SVG segments real-time)
        $measuredTotal = array_sum($giziBuckets);
        $circumference = 238.76;
        $rawItems = [
            ['key' => 'baik', 'label' => 'Gizi Baik (Normal)', 'color' => '#0284c7'],
            ['key' => 'risiko_kurang', 'label' => 'Berisiko Gizi Kurang', 'color' => '#f59e0b'],
            ['key' => 'buruk_wasting', 'label' => 'Wasting / Stunting / Buruk', 'color' => '#ef4444'],
            ['key' => 'lebih', 'label' => 'Gizi Lebih (Overweight)', 'color' => '#ec4899'],
        ];

        $donutItems = [];
        $runningOffset = 0.0;
        foreach ($rawItems as $item) {
            $cnt = $giziBuckets[$item['key']];
            $pctNum = $measuredTotal > 0 ? round(($cnt / $measuredTotal) * 100, 1) : 0.0;
            $dashLen = $measuredTotal > 0 ? round(($cnt / $measuredTotal) * $circumference, 2) : 0.0;
            $donutItems[] = [
                'label' => $item['label'],
                'pct' => number_format($pctNum, 1) . '%',
                'count' => number_format($cnt, 0, ',', '.'),
                'raw_count' => $cnt,
                'color' => $item['color'],
                'dash' => $dashLen,
                'offset' => round(-$runningOffset, 2),
            ];
            $runningOffset += $dashLen;
        }

        $nutritionDistribution = [
            'total' => number_format($measuredTotal, 0, ',', '.'),
            'raw_total' => $measuredTotal,
            'circumference' => $circumference,
            'items' => $donutItems,
        ];

        // 3. Kategori Risiko & Intervensi Real-time
        $riskCategories = [
            ['title' => 'Risiko Stunting TB/U < -2 SD', 'count' => $tbURendahCount . ' anak', 'raw' => $tbURendahCount, 'badge_color' => 'rose', 'icon' => 'arrow-down'],
            ['title' => 'Weight Faltering BB Kurang', 'count' => $weightFalteringCount . ' anak', 'raw' => $weightFalteringCount, 'badge_color' => 'amber', 'icon' => 'scale'],
            ['title' => 'Riwayat BBLR (< 2500 gr)', 'count' => $bblrCount . ' anak', 'raw' => $bblrCount, 'badge_color' => 'sky', 'icon' => 'baby'],
            ['title' => 'Risiko KEK Ibu Hamil (LiLA < 23.5)', 'count' => $kekIbuCount . ' ibu', 'raw' => $kekIbuCount, 'badge_color' => 'pink', 'icon' => 'heart'],
        ];
        $totalRiskCases = $tbURendahCount + $weightFalteringCount + $bblrCount + $kekIbuCount;

        // 4. Tren Kunjungan & Skrining 6 Bulan Terakhir
        $allChildMeasurements = Schema::hasTable('riwayat_tumbuh_kembang')
            ? RiwayatTumbuhKembang::with('anak')
                ->orderByDesc('tanggal_pemeriksaan')
                ->orderByDesc('id')
                ->get()
            : collect();

        $visitTrend = $this->buildVisitTrend($now, $allChildMeasurements, $allPemeriksaan);

        // 5. Tabel Pengukuran Antropometri Balita Terbaru (Real-time dari DB)
        $recentChildren = $allChildMeasurements->take(6)->map(function (RiwayatTumbuhKembang $r) {
            $statusType = strtolower((string) ($r->status_type ?? ''));
            $isAlert = $statusType === 'danger' || $statusType === 'warning' || ($r->z_score_tb_u !== null && (float) $r->z_score_tb_u < -2.0);
            $badge = $statusType === 'danger' || ($r->z_score_tb_u !== null && (float) $r->z_score_tb_u < -2.0)
                ? 'rose'
                : ($statusType === 'warning' ? 'amber' : 'emerald');

            $detailParts = [];
            if ($r->lingkar_kepala) {
                $detailParts[] = 'LK: ' . number_format((float) $r->lingkar_kepala, 1) . ' cm';
            }
            if ($r->z_score_tb_u !== null) {
                $detailParts[] = 'TB/U: ' . number_format((float) $r->z_score_tb_u, 2) . ' SD';
            }

            return [
                'id' => 'ANK-' . str_pad((string) $r->anak_id, 4, '0', STR_PAD_LEFT),
                'anak_id' => $r->anak_id,
                'nama' => $r->anak?->nama ?: 'Anak Terdaftar',
                'sub_info' => $r->usia_bulan . ' Bulan • ' . ($r->faskes_pemeriksa ?: 'Posyandu'),
                'tanggal' => $r->tanggal_pemeriksaan ? Carbon::parse($r->tanggal_pemeriksaan)->translatedFormat('j M Y') : '-',
                'bb_tb' => number_format((float) $r->berat_badan, 1) . ' kg / ' . number_format((float) $r->tinggi_badan, 1) . ' cm',
                'detail_ukur' => !empty($detailParts) ? implode(' • ', $detailParts) : 'Pengukuran Antropometri',
                'status_gizi' => $r->status_pertumbuhan ?: 'Tercatat',
                'badge' => $badge,
                'is_alert' => $isAlert,
                'detail_url' => $r->anak_id ? route('admin.pengukuran.riwayat', $r->anak_id) : route('admin.pengukuran.index'),
            ];
        })->values()->all();

        // 6. Tabel Pemeriksaan Kehamilan (ANC) Terbaru (Real-time dari DB)
        $recentPregnancies = $allPemeriksaan->take(6)->map(function (PemeriksaanKehamilan $p) {
            $lilaRisk = $p->lila !== null && (float) $p->lila > 0 && (float) $p->lila < 23.5;
            $hbRisk = $p->hb !== null && (float) $p->hb > 0 && (float) $p->hb < 11.0;
            $isAlert = $lilaRisk || $hbRisk || ($p->status_tekanan_darah && $p->status_tekanan_darah !== 'normal');

            $statusLabel = $lilaRisk
                ? 'Risiko KEK (LiLA < 23.5)'
                : ($hbRisk ? 'Anemia (Hb < 11)' : 'Normal & Sehat');

            return [
                'id' => 'ANC-' . str_pad((string) $p->id, 4, '0', STR_PAD_LEFT),
                'pemeriksaan_id' => $p->id,
                'nama' => $p->user?->name ?: 'Ibu Hamil',
                'sub_info' => ($p->kehamilan?->gravida ?: 'ANC') . ($p->usia_gestasi_minggu ? ', ' . $p->usia_gestasi_minggu . ' Mgg' : '') . ' • ' . ($p->faskes_pemeriksa ?: 'Posyandu'),
                'tanggal' => $p->tgl_periksa ? Carbon::parse($p->tgl_periksa)->translatedFormat('j M Y') : '-',
                'bb_tb' => ($p->berat_badan ? number_format((float) $p->berat_badan, 1) . ' kg' : '-') . ($p->tekanan_darah ? ' • ' . $p->tekanan_darah . ' mmHg' : ''),
                'detail_ukur' => $p->lila ? 'LiLA: ' . number_format((float) $p->lila, 1) . ' cm' : 'Pemeriksaan ANC Rutin',
                'status_gizi' => $statusLabel,
                'badge' => $isAlert ? 'amber' : 'emerald',
                'is_alert' => $isAlert,
                'detail_url' => route('admin.pemeriksaan.show', $p->id),
            ];
        })->values()->all();

        // 7. Peringatan Klinis Mendesak Real-time (dari kasus anak risiko tinggi / stunting & ibu hamil KEK / anemia)
        $urgentAlerts = $this->buildUrgentAlerts($allChildMeasurements, $latestPregByKey);

        return view('DashboardAdmin.index', compact(
            'adminName',
            'adminEmail',
            'adminRole',
            'faskesName',
            'nipStr',
            'tanggalHariIni',
            'statistics',
            'nutritionDistribution',
            'riskCategories',
            'totalRiskCases',
            'visitTrend',
            'recentChildren',
            'recentPregnancies',
            'urgentAlerts'
        ));
    }

    /**
     * Bangun data tren kunjungan 6 bulan terakhir (Riwayat Tumbuh Kembang vs Pemeriksaan ANC).
     */
    private function buildVisitTrend(Carbon $now, Collection $childMeasurements, Collection $pregnancies): array
    {
        $months = [];
        for ($i = 5; $i >= 0; $i--) {
            $m = $now->copy()->startOfMonth()->subMonths($i);
            $months[] = [
                'key' => $m->format('Y-m'),
                'label' => $m->translatedFormat('M'),
                'balita' => 0,
                'anc' => 0,
            ];
        }

        $indexByKey = [];
        foreach ($months as $idx => $m) {
            $indexByKey[$m['key']] = $idx;
        }

        foreach ($childMeasurements as $r) {
            if (!$r->tanggal_pemeriksaan) {
                continue;
            }
            $k = Carbon::parse($r->tanggal_pemeriksaan)->format('Y-m');
            if (isset($indexByKey[$k])) {
                $months[$indexByKey[$k]]['balita']++;
            }
        }

        foreach ($pregnancies as $p) {
            if (!$p->tgl_periksa) {
                continue;
            }
            $k = Carbon::parse($p->tgl_periksa)->format('Y-m');
            if (isset($indexByKey[$k])) {
                $months[$indexByKey[$k]]['anc']++;
            }
        }

        $maxVal = 1;
        foreach ($months as $m) {
            $maxVal = max($maxVal, $m['balita'], $m['anc']);
        }

        $xs = [10, 66, 122, 178, 234, 290];
        $balitaPts = [];
        $ancPts = [];
        foreach ($months as $idx => $m) {
            $x = $xs[$idx];
            $yBalita = round(110 - (($m['balita'] / $maxVal) * 85), 1);
            $yAnc = round(110 - (($m['anc'] / $maxVal) * 85), 1);
            $balitaPts[] = "{$x},{$yBalita}";
            $ancPts[] = "{$x},{$yAnc}";
        }

        $totalBalitaVisits = array_sum(array_column($months, 'balita'));
        $totalAncVisits = array_sum(array_column($months, 'anc'));

        return [
            'period_label' => $months[0]['label'] . ' – ' . $months[5]['label'] . ' ' . $now->format('Y'),
            'badge' => ($totalBalitaVisits + $totalAncVisits) > 0 ? 'Real-time 6 Bln' : 'Belum Ada Kunjungan',
            'months' => $months,
            'balita_points' => implode(' ', $balitaPts),
            'balita_area' => '10,110 ' . implode(' ', $balitaPts) . ' 290,110',
            'balita_last' => explode(',', end($balitaPts)),
            'anc_points' => implode(' ', $ancPts),
            'anc_area' => '10,110 ' . implode(' ', $ancPts) . ' 290,110',
            'anc_last' => explode(',', end($ancPts)),
            'total_balita' => $totalBalitaVisits,
            'total_anc' => $totalAncVisits,
        ];
    }

    /**
     * Kumpulkan peringatan klinis mendesak secara real-time dari data balita & ibu hamil.
     */
    private function buildUrgentAlerts(Collection $allChildMeasurements, Collection $latestPregByKey): array
    {
        $alerts = [];

        $latestByChild = $allChildMeasurements->unique('anak_id');
        foreach ($latestByChild as $r) {
            if (!$r->anak) {
                continue;
            }
            $isStunting = $r->z_score_tb_u !== null && (float) $r->z_score_tb_u < -2.0;
            $isDanger = strtolower((string) ($r->status_type ?? '')) === 'danger';
            if (!$isStunting && !$isDanger) {
                continue;
            }

            $alerts[] = [
                'type' => 'stunting',
                'tag' => $isStunting ? 'STUNTING TB/U ' . number_format((float) $r->z_score_tb_u, 1) . ' SD' : strtoupper((string) ($r->status_pertumbuhan ?: 'RISIKO PERTUMBUHAN')),
                'time' => $r->tanggal_pemeriksaan ? Carbon::parse($r->tanggal_pemeriksaan)->translatedFormat('j M Y') : '-',
                'title' => $r->anak->nama . ' (' . $r->usia_bulan . ' Bulan)',
                'detail' => ($r->faskes_pemeriksa ?: 'Posyandu') . ' • ' . ($r->catatan_klinis ?: 'Perlu tindak lanjut intervensi gizi anak.'),
                'primary_url' => route('admin.pengukuran.riwayat', $r->anak_id),
                'btn_primary' => 'Riwayat & Intervensi',
            ];

            if (count($alerts) >= 2) {
                break;
            }
        }

        foreach ($latestPregByKey as $p) {
            $isKek = $p->lila !== null && (float) $p->lila > 0 && (float) $p->lila < 23.5;
            $isAnemia = $p->hb !== null && (float) $p->hb > 0 && (float) $p->hb < 11.0;
            if (!$isKek && !$isAnemia) {
                continue;
            }

            $alerts[] = [
                'type' => 'kek',
                'tag' => $isKek ? 'IBU HAMIL RISIKO KEK' : 'IBU HAMIL ANEMIA',
                'time' => $p->tgl_periksa ? Carbon::parse($p->tgl_periksa)->translatedFormat('j M Y') : '-',
                'title' => ($p->user?->name ?: 'Ibu Hamil') . ($p->usia_gestasi_minggu ? " ({$p->usia_gestasi_minggu} Mgg)" : ''),
                'detail' => ($isKek ? 'LiLA: ' . number_format((float) $p->lila, 1) . ' cm (< 23.5 cm)' : 'Hb: ' . number_format((float) $p->hb, 1) . ' g/dL') . ' • ' . ($p->catatan_klinis ?: 'Perlu tindak lanjut PMT & pemeriksaan ANC.'),
                'primary_url' => route('admin.pemeriksaan.show', $p->id),
                'btn_primary' => 'Detail Pemeriksaan ANC',
            ];

            if (count($alerts) >= 4) {
                break;
            }
        }

        return $alerts;
    }
}

