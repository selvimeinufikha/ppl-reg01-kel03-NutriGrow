<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\InformasiNutrisi;
use App\Models\Kehamilan;
use App\Models\Notifikasi;
use App\Models\PemeriksaanKehamilan;
use App\Models\PengingatAnak;
use App\Models\PengingatPemeriksaan;
use App\Notifications\StuntingRiskAlertNotification;
use App\Services\NotifikasiService;
use App\Services\PengingatAnakService;
use App\Services\PengingatPemeriksaanService;
use App\Services\PregnancyCalculatorService;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;

class DashboardPenggunaController extends Controller
{
    /**
     * Tampilkan halaman Dashboard Pengguna (Keluarga) secara real-time.
     */
    public function index()
    {
        $user = Auth::user();
        if (!$user) {
            return redirect()->route('login');
        }

        $userName = $user->name;
        $userId = 'NGW-' . str_pad((string) $user->id, 5, '0', STR_PAD_LEFT);

        // Tanggal real-time berbahasa Indonesia
        Carbon::setLocale('id');
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $todayDate = $today->format('Y-m-d');
        $tanggalHariIni = $now->translatedFormat('l, j F Y');

        // Ambil data kehamilan aktif khusus milik pengguna yang sedang login
        $kehamilanAktif = $user->kehamilanAktif ?: Kehamilan::where('user_id', $user->id)
            ->where('status', 'berlangsung')
            ->latest()
            ->first();

        // PBI-015: Riwayat & Pemeriksaan Terkini milik pengguna (mencakup seluruh kehamilan pengguna)
        $userKehamilanIds = Kehamilan::where('user_id', $user->id)->pluck('id');
        $riwayatPemeriksaan = PemeriksaanKehamilan::with(['nakes', 'kehamilan'])
            ->where(function ($query) use ($user, $userKehamilanIds) {
                $query->where('user_id', $user->id);
                if ($userKehamilanIds->isNotEmpty()) {
                    $query->orWhereIn('kehamilan_id', $userKehamilanIds);
                }
            })
            ->orderByDesc('tgl_periksa')
            ->orderByDesc('id')
            ->take(6)
            ->get();

        $pemeriksaanTerbaru = ($kehamilanAktif && method_exists($kehamilanAktif, 'pemeriksaans'))
            ? $kehamilanAktif->pemeriksaans()->with('nakes')->orderByDesc('tgl_periksa')->orderByDesc('id')->first()
            : null;

        if (!$pemeriksaanTerbaru) {
            $pemeriksaanTerbaru = $riwayatPemeriksaan->first();
        }

        // Data Anak & pengukuran terakhir milik pengguna
        $anakList = Anak::with(['riwayatTumbuhKembang' => function ($query) {
            $query->orderBy('tanggal_pemeriksaan', 'desc')->orderBy('id', 'desc');
        }])
            ->where('user_id', $user->id)
            ->orderBy('created_at', 'desc')
            ->get();

        // Sinkronkan & ambil pengingat kontrol kehamilan serta anak yang aktif
        app(PengingatPemeriksaanService::class)->sinkronisasiDanKirim($today, $user->id);
        app(PengingatAnakService::class)->sinkronisasiDanKirim($now, $user->id);

        $pengingatAktifDashboard = PengingatPemeriksaan::with(['pemeriksaan.nakes'])
            ->where('user_id', $user->id)
            ->whereIn('status_pengiriman', ['terkirim', 'dibaca'])
            ->whereDate('tgl_mulai_pengingat', '<=', $todayDate)
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->get();

        $pengingatAnakAktifDashboard = PengingatAnak::with(['anak'])
            ->where('user_id', $user->id)
            ->whereIn('status_pengiriman', ['terkirim', 'dibaca'])
            ->where('scheduled_notify_at', '<=', $now->format('Y-m-d H:i:s'))
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->get();

        $unreadReminderCount = $pengingatAktifDashboard->where('status_pengiriman', 'terkirim')->count()
            + $pengingatAnakAktifDashboard->where('status_pengiriman', 'terkirim')->count();

        // Status Kehamilan Real-time (null jika belum ada kehamilan aktif)
        $kehamilanStatus = $this->buildKehamilanStatus($kehamilanAktif, $pemeriksaanTerbaru, $today);

        // Jadwal Pemeriksaan Terdekat Real-time (null jika belum ada jadwal kontrol / anak mendatang)
        $jadwalTerdekat = $this->buildJadwalTerdekat($user->id, $pemeriksaanTerbaru, $todayDate, $today);

        // Fokus Gizi Real-time dari data InformasiNutrisi di database
        $fokusGiziTitle = $kehamilanStatus && $kehamilanStatus['trimester']
            ? 'Fokus Gizi Trimester ' . $kehamilanStatus['trimester']
            : ($anakList->isNotEmpty() ? 'Fokus Gizi Anak & Keluarga' : 'Rekomendasi Nutrisi Terkini');

        $fokusGiziItems = collect();
        if (Schema::hasTable('informasi_nutrisis')) {
            $targetFase = $kehamilanAktif
                ? 'Masa Kehamilan'
                : ($anakList->isNotEmpty() ? 'Tumbuh Kembang Anak' : null);

            if ($targetFase) {
                $fokusGiziItems = InformasiNutrisi::where('kategori_fase', $targetFase)
                    ->latest()
                    ->take(3)
                    ->get();
            }

            if ($fokusGiziItems->isEmpty()) {
                $fokusGiziItems = InformasiNutrisi::latest()->take(3)->get();
            }
        }

        // Notifikasi Risiko Stunting (Laravel Notification)
        $stuntingNotifications = collect();
        if (Schema::hasTable('notifications')) {
            $stuntingNotifications = $user->notifications()
                ->where('type', StuntingRiskAlertNotification::class)
                ->latest()
                ->take(5)
                ->get();
        }

        // PBI-040 & PBI-041: Sinkronisasi & ambil notifikasi kesehatan milik pengguna
        $notifikasiTerbaru = collect();
        $unreadNotifCount = 0;
        if (Schema::hasTable('notifikasis')) {
            NotifikasiService::sinkronkanNotifikasiJadwalKontrolUntukUser((int) $user->id);
            NotifikasiService::sinkronkanNotifikasiRisikoStuntingUntukUser((int) $user->id);
            $unreadNotifCount = Notifikasi::untukUser((int) $user->id)->belumDibaca()->count();
            $notifikasiTerbaru = Notifikasi::untukUser((int) $user->id)
                ->with(['anak', 'edukasiGizi'])
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc')
                ->take(4)
                ->get();
        }

        return view('DashboardPengguna.index', [
            'user' => $user,
            'userName' => $userName,
            'userId' => $userId,
            'tanggalHariIni' => $tanggalHariIni,
            'faskesName' => $pemeriksaanTerbaru?->faskes_pemeriksa,
            'kehamilanStatus' => $kehamilanStatus,
            'kehamilanAktif' => $kehamilanAktif,
            'anakList' => $anakList,
            'jadwalTerdekat' => $jadwalTerdekat,
            'fokusGiziTitle' => $fokusGiziTitle,
            'fokusGiziItems' => $fokusGiziItems,
            'riwayatPemeriksaan' => $riwayatPemeriksaan,
            'pemeriksaanTerbaru' => $pemeriksaanTerbaru,
            'pengingatAktifDashboard' => $pengingatAktifDashboard,
            'pengingatAnakAktifDashboard' => $pengingatAnakAktifDashboard,
            'unreadReminderCount' => $unreadReminderCount,
            'stuntingNotifications' => $stuntingNotifications,
            'notifikasiTerbaru' => $notifikasiTerbaru,
            'unreadNotifCount' => $unreadNotifCount,
        ]);
    }

    /**
     * Susun status kehamilan real-time dari data kehamilan dan pemeriksaan terakhir.
     */
    private function buildKehamilanStatus(?Kehamilan $kehamilanAktif, $pemeriksaanTerbaru, Carbon $today): ?array
    {
        if (!$kehamilanAktif) {
            return null;
        }

        $perubahanBb = null;
        if ($pemeriksaanTerbaru && $pemeriksaanTerbaru->perubahan_bb !== null) {
            $nilai = (float) $pemeriksaanTerbaru->perubahan_bb;
            $perubahanBb = ($nilai >= 0 ? '+' : '') . number_format($nilai, 1) . ' kg';
        } elseif ($pemeriksaanTerbaru && $pemeriksaanTerbaru->berat_badan !== null) {
            $perubahanBb = number_format((float) $pemeriksaanTerbaru->berat_badan, 1) . ' kg';
        }

        $beratTerakhir = ($pemeriksaanTerbaru && $pemeriksaanTerbaru->berat_badan !== null)
            ? number_format((float) $pemeriksaanTerbaru->berat_badan, 1) . ' kg'
            : null;

        $tensi = ($pemeriksaanTerbaru && $pemeriksaanTerbaru->tekanan_darah)
            ? $pemeriksaanTerbaru->tekanan_darah
            : null;

        $statusTensi = $pemeriksaanTerbaru?->status_tekanan_darah
            ? ucfirst(str_replace('_', ' ', $pemeriksaanTerbaru->status_tekanan_darah))
            : null;

        if ($kehamilanAktif->hpht) {
            $calc = PregnancyCalculatorService::hitungLengkap($kehamilanAktif->hpht);
            $pemeriksaanKehamilanAktif = ($pemeriksaanTerbaru && (int) $pemeriksaanTerbaru->kehamilan_id === (int) $kehamilanAktif->id)
                ? $pemeriksaanTerbaru
                : null;
            $minggu = $pemeriksaanKehamilanAktif?->usia_gestasi_minggu ?? $calc['usia_minggu'];
            $trimesterNomor = $pemeriksaanKehamilanAktif?->trimester ?? $calc['trimester']['nomor'];

            return [
                'trimester' => $trimesterNomor,
                'trimesterLabel' => $calc['trimester']['label'],
                'fokusKesehatan' => $calc['trimester']['fokus_kesehatan'] ?? 'Pantau perkembangan kehamilan secara berkala.',
                'minggu' => $minggu,
                'hari' => $calc['usia_hari'],
                'hpl' => $calc['hpl_formatted'],
                'sisaHari' => $calc['sisa_hari'],
                'persentase' => (int) min(100, round($calc['persentase'])),
                'ukuranJanin' => $calc['milestone']['nama'] . ' (' . $calc['milestone']['panjang'] . ', ' . $calc['milestone']['berat'] . ')',
                'milestoneBerat' => $calc['milestone']['berat'],
                'milestonePanjang' => $calc['milestone']['panjang'],
                'milestoneDeskripsi' => $calc['milestone']['deskripsi'] ?? '',
                'beratBadan' => $perubahanBb,
                'beratBadanTerakhir' => $beratTerakhir,
                'tensi' => $tensi,
                'statusTensi' => $statusTensi,
                'kehamilanId' => $kehamilanAktif->id,
            ];
        }

        $hplDate = $kehamilanAktif->hpl ? Carbon::parse($kehamilanAktif->hpl)->startOfDay() : null;
        $minggu = $pemeriksaanTerbaru?->usia_gestasi_minggu;
        $trimesterNomor = $pemeriksaanTerbaru?->trimester;
        $milestone = $minggu !== null ? PregnancyCalculatorService::getMilestoneJanin((int) $minggu) : null;

        return [
            'trimester' => $trimesterNomor,
            'trimesterLabel' => $trimesterNomor ? "Trimester {$trimesterNomor}" : null,
            'fokusKesehatan' => null,
            'minggu' => $minggu,
            'hari' => 0,
            'hpl' => $hplDate ? $hplDate->translatedFormat('d M Y') : null,
            'sisaHari' => $hplDate ? max(0, (int) $today->diffInDays($hplDate, false)) : null,
            'persentase' => $minggu !== null ? (int) min(100, round(($minggu / 40) * 100)) : 0,
            'ukuranJanin' => $milestone ? $milestone['nama'] . ' (' . $milestone['panjang'] . ', ' . $milestone['berat'] . ')' : null,
            'milestoneBerat' => $milestone['berat'] ?? null,
            'milestonePanjang' => $milestone['panjang'] ?? null,
            'milestoneDeskripsi' => $milestone['deskripsi'] ?? '',
            'beratBadan' => $perubahanBb,
            'beratBadanTerakhir' => $beratTerakhir,
            'tensi' => $tensi,
            'statusTensi' => $statusTensi,
            'kehamilanId' => $kehamilanAktif->id,
        ];
    }

    /**
     * Ambil jadwal pemeriksaan terdekat yang benar-benar ada di database.
     */
    private function buildJadwalTerdekat(int $userId, $pemeriksaanTerbaru, string $todayDate, Carbon $today): ?array
    {
        $kandidat = [];

        $nextAncReminder = PengingatPemeriksaan::with(['pemeriksaan.nakes'])
            ->where('user_id', $userId)
            ->where('status_pengiriman', '!=', 'selesai')
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->first();

        if ($nextAncReminder) {
            $tgl = Carbon::parse($nextAncReminder->tgl_kontrol)->startOfDay();
            $days = (int) $today->diffInDays($tgl, false);
            $kandidat[] = [
                'sortDate' => $tgl->format('Y-m-d'),
                'kategori' => 'kehamilan',
                'nama' => $nextAncReminder->judul ?: 'Antenatal Care (ANC) & Kontrol Kehamilan',
                'pemeriksa' => $nextAncReminder->nama_pemeriksa ?: ($nextAncReminder->pemeriksaan?->nakes?->name ?: 'Tenaga Kesehatan'),
                'faskes' => $nextAncReminder->faskes_tujuan ?: ($nextAncReminder->pemeriksaan?->faskes_pemeriksa ?: 'Posyandu / Faskes Terdaftar'),
                'hariTanggal' => $tgl->translatedFormat('l, j F Y'),
                'waktu' => $nextAncReminder->pemeriksaan?->jam_periksa ? $nextAncReminder->pemeriksaan->jam_periksa . ' WIB' : 'Sesuai Jadwal Layanan',
                'sisaHari' => $days === 0 ? 'Hari Ini' : ($days === 1 ? 'Besok' : "{$days} Hari Lagi"),
                'status' => $nextAncReminder->status_pengiriman === 'dibaca' ? 'Sudah Dibaca' : 'Terjadwal',
                'detailUrl' => route('reminder-pemeriksaan.index'),
                'indikator' => array_values(array_filter([
                    $pemeriksaanTerbaru?->djj ? ['label' => 'Detak Jantung Janin', 'value' => $pemeriksaanTerbaru->djj . ' bpm'] : null,
                    $pemeriksaanTerbaru?->hb ? ['label' => 'Hemoglobin (Hb)', 'value' => number_format((float) $pemeriksaanTerbaru->hb, 1) . ' g/dL'] : null,
                    $pemeriksaanTerbaru?->lila ? ['label' => 'Lingkar Lengan (LiLA)', 'value' => number_format((float) $pemeriksaanTerbaru->lila, 1) . ' cm'] : null,
                ])),
            ];
        } elseif ($pemeriksaanTerbaru && $pemeriksaanTerbaru->tgl_kontrol_berikutnya && Carbon::parse($pemeriksaanTerbaru->tgl_kontrol_berikutnya)->startOfDay()->gte($today)) {
            $tgl = Carbon::parse($pemeriksaanTerbaru->tgl_kontrol_berikutnya)->startOfDay();
            $days = (int) $today->diffInDays($tgl, false);
            $kandidat[] = [
                'sortDate' => $tgl->format('Y-m-d'),
                'kategori' => 'kehamilan',
                'nama' => 'Kontrol Pemeriksaan Kehamilan (ANC)',
                'pemeriksa' => $pemeriksaanTerbaru->nakes?->name ?: 'Tenaga Kesehatan',
                'faskes' => $pemeriksaanTerbaru->faskes_pemeriksa ?: 'Posyandu / Faskes Terdaftar',
                'hariTanggal' => $tgl->translatedFormat('l, j F Y'),
                'waktu' => $pemeriksaanTerbaru->jam_periksa ? $pemeriksaanTerbaru->jam_periksa . ' WIB' : 'Sesuai Jadwal Layanan',
                'sisaHari' => $days === 0 ? 'Hari Ini' : ($days === 1 ? 'Besok' : "{$days} Hari Lagi"),
                'status' => 'Terjadwal',
                'detailUrl' => route('reminder-pemeriksaan.index'),
                'indikator' => array_values(array_filter([
                    $pemeriksaanTerbaru->djj ? ['label' => 'Detak Jantung Janin', 'value' => $pemeriksaanTerbaru->djj . ' bpm'] : null,
                    $pemeriksaanTerbaru->hb ? ['label' => 'Hemoglobin (Hb)', 'value' => number_format((float) $pemeriksaanTerbaru->hb, 1) . ' g/dL'] : null,
                    $pemeriksaanTerbaru->lila ? ['label' => 'Lingkar Lengan (LiLA)', 'value' => number_format((float) $pemeriksaanTerbaru->lila, 1) . ' cm'] : null,
                ])),
            ];
        }

        $nextAnakReminder = PengingatAnak::with(['anak'])
            ->where('user_id', $userId)
            ->where('status_pengiriman', '!=', 'selesai')
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->first();

        if ($nextAnakReminder) {
            $tgl = Carbon::parse($nextAnakReminder->tgl_kontrol)->startOfDay();
            $days = (int) $today->diffInDays($tgl, false);
            $kandidat[] = [
                'sortDate' => $tgl->format('Y-m-d'),
                'kategori' => 'anak',
                'nama' => $nextAnakReminder->judul ?: 'Penimbangan & Imunisasi Anak',
                'pemeriksa' => $nextAnakReminder->nama_pemeriksa ?: 'Tenaga Kesehatan Posyandu',
                'faskes' => $nextAnakReminder->faskes_tujuan ?: 'Posyandu Terdaftar',
                'hariTanggal' => $tgl->translatedFormat('l, j F Y'),
                'waktu' => $nextAnakReminder->waktu_kontrol ? $nextAnakReminder->waktu_kontrol . ' WIB' : 'Sesuai Jadwal Layanan',
                'sisaHari' => $days === 0 ? 'Hari Ini' : ($days === 1 ? 'Besok' : "{$days} Hari Lagi"),
                'status' => $nextAnakReminder->status_pengiriman === 'dibaca' ? 'Sudah Dibaca' : 'Terjadwal',
                'detailUrl' => route('reminder-pemeriksaan.index', ['kategori' => 'anak']),
                'indikator' => array_values(array_filter([
                    $nextAnakReminder->anak ? ['label' => 'Nama Anak', 'value' => $nextAnakReminder->anak->nama] : null,
                    $nextAnakReminder->jenis_layanan ? ['label' => 'Jenis Layanan', 'value' => $nextAnakReminder->jenis_layanan] : null,
                    $nextAnakReminder->rencana_imunisasi ? ['label' => 'Imunisasi', 'value' => $nextAnakReminder->rencana_imunisasi] : null,
                ])),
            ];
        }

        if (empty($kandidat)) {
            return null;
        }

        usort($kandidat, fn (array $a, array $b) => strcmp($a['sortDate'], $b['sortDate']));

        return $kandidat[0];
    }
}

