<?php

namespace App\Http\Controllers;

use App\Models\Anak;
use App\Models\PengingatAnak;
use App\Models\PengingatPemeriksaan;
use App\Services\PengingatAnakService;
use App\Services\PengingatPemeriksaanService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReminderPemeriksaanController extends Controller
{
    public function __construct(
        private PengingatPemeriksaanService $pengingatService,
        private PengingatAnakService $pengingatAnakService
    ) {
    }

    /**
     * Tampilkan halaman terpadu Reminder Pemeriksaan (Kehamilan serta Penimbangan & Imunisasi Anak)
     * milik pengguna yang login.
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        Carbon::setLocale('id');
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $todayDate = $today->format('Y-m-d');
        $tanggalHariIni = $now->translatedFormat('l, j F Y');
        $userName = $user ? $user->name : 'Pengguna';

        $kategori = $request->query('kategori', 'semua');
        if (!in_array($kategori, ['semua', 'kehamilan', 'anak'], true)) {
            $kategori = 'semua';
        }

        // 1. Sinkronkan & kirim pengingat jatuh tempo (Kehamilan H-3 s.d. Hari H, Anak H-1/H-2 sesuai jadwal <= 5 menit)
        $this->pengingatService->sinkronisasiDanKirim($today, $user->id);
        $this->pengingatAnakService->sinkronisasiDanKirim($now, $user->id);

        // 2. Pengingat Pemeriksaan Kehamilan
        $pengingatAktif = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
            ->where('user_id', $user->id)
            ->whereIn('status_pengiriman', ['terkirim', 'dibaca'])
            ->whereDate('tgl_mulai_pengingat', '<=', $todayDate)
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->get();

        $jadwalMendatang = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
            ->where('user_id', $user->id)
            ->where('status_pengiriman', 'terjadwal')
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->get();

        $riwayatPengingat = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
            ->where('user_id', $user->id)
            ->where(function ($q) use ($todayDate) {
                $q->whereIn('status_pengiriman', ['selesai'])
                    ->orWhereDate('tgl_kontrol', '<', $todayDate);
            })
            ->orderBy('tgl_kontrol', 'desc')
            ->limit(10)
            ->get();

        // 3. Pengingat Penimbangan & Imunisasi Anak
        $anakList = Anak::where('user_id', $user->id)
            ->orderBy('nama', 'asc')
            ->get();

        $anakFilter = $request->query('anak_id', 'all');
        $anakIdFilter = ($anakFilter !== 'all' && ctype_digit((string) $anakFilter))
            ? (int) $anakFilter
            : null;

        if ($anakIdFilter !== null && !$anakList->contains('id', $anakIdFilter)) {
            $anakIdFilter = null;
            $anakFilter = 'all';
        }

        $anakDropdownOptions = [['val' => 'all', 'label' => 'Semua Anak']];
        foreach ($anakList as $anak) {
            $anakDropdownOptions[] = [
                'val' => (string) $anak->id,
                'label' => $anak->nama,
            ];
        }

        $anakAktifQuery = PengingatAnak::with(['anak', 'pengukuran.nakes'])
            ->where('user_id', $user->id)
            ->whereIn('status_pengiriman', ['terkirim', 'dibaca'])
            ->where('scheduled_notify_at', '<=', $now->format('Y-m-d H:i:s'))
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->orderBy('waktu_kontrol', 'asc');
        if ($anakIdFilter !== null) {
            $anakAktifQuery->where('anak_id', $anakIdFilter);
        }
        $pengingatAnakAktif = $anakAktifQuery->get();

        $anakMendatangQuery = PengingatAnak::with(['anak', 'pengukuran.nakes'])
            ->where('user_id', $user->id)
            ->where('status_pengiriman', 'terjadwal')
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->orderBy('waktu_kontrol', 'asc');
        if ($anakIdFilter !== null) {
            $anakMendatangQuery->where('anak_id', $anakIdFilter);
        }
        $jadwalAnakMendatang = $anakMendatangQuery->get();

        $anakRiwayatQuery = PengingatAnak::with(['anak', 'pengukuran.nakes'])
            ->where('user_id', $user->id)
            ->where(function ($q) use ($todayDate) {
                $q->where('status_pengiriman', 'selesai')
                    ->orWhereDate('tgl_kontrol', '<', $todayDate);
            })
            ->orderBy('tgl_kontrol', 'desc');
        if ($anakIdFilter !== null) {
            $anakRiwayatQuery->where('anak_id', $anakIdFilter);
        }
        $riwayatAnakPengingat = $anakRiwayatQuery->limit(10)->get();

        // Terapkan filter kategori tampilan pada view
        $tampilKehamilan = in_array($kategori, ['semua', 'kehamilan'], true);
        $tampilAnak = in_array($kategori, ['semua', 'anak'], true);

        $jumlahAktifTampil = ($tampilKehamilan ? $pengingatAktif->count() : 0)
            + ($tampilAnak ? $pengingatAnakAktif->count() : 0);

        $jumlahMendatangTampil = ($tampilKehamilan ? $jadwalMendatang->count() : 0)
            + ($tampilAnak ? $jadwalAnakMendatang->count() : 0);

        $jumlahBelumDibaca = ($tampilKehamilan ? $pengingatAktif->where('status_pengiriman', 'terkirim')->count() : 0)
            + ($tampilAnak ? $pengingatAnakAktif->where('status_pengiriman', 'terkirim')->count() : 0);

        // Jadwal kontrol terdekat (gabungan kehamilan & anak sesuai filter)
        $kandidatJadwal = collect();
        if ($tampilKehamilan) {
            foreach ($pengingatAktif->concat($jadwalMendatang) as $item) {
                $kandidatJadwal->push([
                    'tanggal' => $item->tgl_kontrol,
                    'judul' => 'Kontrol Kehamilan',
                    'label' => $item->labelWaktuTersisa($today),
                ]);
            }
        }
        if ($tampilAnak) {
            foreach ($pengingatAnakAktif->concat($jadwalAnakMendatang) as $item) {
                $kandidatJadwal->push([
                    'tanggal' => $item->tgl_kontrol,
                    'judul' => ($item->anak?->nama ?? 'Anak') . ' • ' . $item->waktu_kontrol . ' WIB',
                    'label' => $item->labelWaktuTersisa($today),
                ]);
            }
        }
        $jadwalTerdekatInfo = $kandidatJadwal
            ->sortBy(fn ($k) => $k['tanggal']->format('Y-m-d'))
            ->first();

        $jadwalTerdekat = $pengingatAktif->first() ?: $jadwalMendatang->first();

        return view('DashboardPengguna.reminder-pemeriksaan.index', compact(
            'user',
            'userName',
            'tanggalHariIni',
            'today',
            'now',
            'kategori',
            'tampilKehamilan',
            'tampilAnak',
            'pengingatAktif',
            'jadwalMendatang',
            'riwayatPengingat',
            'anakList',
            'anakFilter',
            'anakDropdownOptions',
            'pengingatAnakAktif',
            'jadwalAnakMendatang',
            'riwayatAnakPengingat',
            'jadwalTerdekat',
            'jadwalTerdekatInfo',
            'jumlahAktifTampil',
            'jumlahMendatangTampil',
            'jumlahBelumDibaca'
        ));
    }

    /**
     * Tandai notifikasi pengingat kehamilan milik pengguna sebagai sudah dibaca.
     */
    public function markAsRead(int $id): RedirectResponse
    {
        $user = Auth::user();
        $pengingat = PengingatPemeriksaan::where('user_id', $user->id)->findOrFail($id);

        if ($pengingat->status_pengiriman === 'terkirim') {
            $pengingat->update([
                'status_pengiriman' => 'dibaca',
                'dibaca_at' => Carbon::now(),
            ]);
        }

        $user->unreadNotifications()
            ->where('data->pengingat_id', $pengingat->id)
            ->update(['read_at' => Carbon::now()]);

        return redirect()->route('reminder-pemeriksaan.index')
            ->with('success', 'Pengingat jadwal kontrol kehamilan ditandai telah dibaca.');
    }

    /**
     * Tandai jadwal kontrol kehamilan sudah dilaksanakan / selesai.
     */
    public function markAsDone(int $id): RedirectResponse
    {
        $user = Auth::user();
        $pengingat = PengingatPemeriksaan::where('user_id', $user->id)->findOrFail($id);

        $pengingat->update([
            'status_pengiriman' => 'selesai',
            'dibaca_at' => $pengingat->dibaca_at ?? Carbon::now(),
        ]);

        $user->unreadNotifications()
            ->where('data->pengingat_id', $pengingat->id)
            ->update(['read_at' => Carbon::now()]);

        return redirect()->route('reminder-pemeriksaan.index')
            ->with('success', 'Jadwal kontrol kehamilan ditandai selesai.');
    }

    /**
     * Tandai pengingat penimbangan & imunisasi anak sebagai sudah dibaca.
     */
    public function markAnakAsRead(int $id): RedirectResponse
    {
        $user = Auth::user();
        $pengingat = PengingatAnak::where('user_id', $user->id)->findOrFail($id);

        if ($pengingat->status_pengiriman === 'terkirim') {
            $pengingat->update([
                'status_pengiriman' => 'dibaca',
                'dibaca_at' => Carbon::now(),
            ]);
        }

        $user->unreadNotifications()
            ->where('data->pengingat_anak_id', $pengingat->id)
            ->update(['read_at' => Carbon::now()]);

        return redirect()->route('reminder-pemeriksaan.index')
            ->with('success', 'Pengingat penimbangan & imunisasi anak ditandai telah dibaca.');
    }

    /**
     * Tandai kunjungan penimbangan & imunisasi anak sebagai selesai dilakukan.
     */
    public function markAnakAsDone(int $id): RedirectResponse
    {
        $user = Auth::user();
        $pengingat = PengingatAnak::where('user_id', $user->id)->findOrFail($id);

        $now = Carbon::now();
        $pengingat->update([
            'status_pengiriman' => 'selesai',
            'dibaca_at' => $pengingat->dibaca_at ?? $now,
        ]);

        $user->unreadNotifications()
            ->where('data->pengingat_anak_id', $pengingat->id)
            ->update(['read_at' => $now]);

        return redirect()->route('reminder-pemeriksaan.index')
            ->with('success', 'Kunjungan penimbangan & imunisasi anak ditandai selesai.');
    }
}
