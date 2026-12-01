<?php

namespace App\Http\Controllers;

use App\Models\PengingatPemeriksaan;
use App\Services\PengingatPemeriksaanService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class ReminderPemeriksaanController extends Controller
{
    public function __construct(private PengingatPemeriksaanService $pengingatService)
    {
    }

    /**
     * Tampilkan halaman Reminder Pemeriksaan Kehamilan milik pengguna yang login.
     * Otomatis menyinkronkan jadwal kontrol berikutnya dan memproses pengiriman pengingat jatuh tempo.
     */
    public function index(): View
    {
        $user = Auth::user();
        Carbon::setLocale('id');
        $today = Carbon::now()->startOfDay();
        $todayDate = $today->format('Y-m-d');
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');
        $userName = $user ? $user->name : 'Pengguna';

        // 1. Sinkronkan jadwal kontrol dari data pemeriksaan dan kirim pengingat yang sudah masuk rentang H-3 s.d. Hari H
        $this->pengingatService->sinkronisasiDanKirim($today, $user->id);

        // 2. Pengingat aktif (tampil sebelum jadwal tiba: status terkirim / dibaca & belum lewat tanggal kontrol)
        $pengingatAktif = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
            ->where('user_id', $user->id)
            ->whereIn('status_pengiriman', ['terkirim', 'dibaca'])
            ->whereDate('tgl_mulai_pengingat', '<=', $todayDate)
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->get();

        // 3. Jadwal kontrol mendatang yang belum memasuki waktu pengingat (masih > H-3)
        $jadwalMendatang = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
            ->where('user_id', $user->id)
            ->where('status_pengiriman', 'terjadwal')
            ->whereDate('tgl_kontrol', '>=', $todayDate)
            ->orderBy('tgl_kontrol', 'asc')
            ->get();

        // 4. Riwayat pengingat sebelumnya (sudah selesai atau tanggal kontrol lewat)
        $riwayatPengingat = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
            ->where('user_id', $user->id)
            ->where(function ($q) use ($todayDate) {
                $q->whereIn('status_pengiriman', ['selesai'])
                    ->orWhereDate('tgl_kontrol', '<', $todayDate);
            })
            ->orderBy('tgl_kontrol', 'desc')
            ->limit(10)
            ->get();

        $jadwalTerdekat = $pengingatAktif->first() ?: $jadwalMendatang->first();
        $jumlahBelumDibaca = $pengingatAktif->where('status_pengiriman', 'terkirim')->count();

        return view('DashboardPengguna.reminder-pemeriksaan.index', compact(
            'user',
            'userName',
            'tanggalHariIni',
            'today',
            'pengingatAktif',
            'jadwalMendatang',
            'riwayatPengingat',
            'jadwalTerdekat',
            'jumlahBelumDibaca'
        ));
    }

    /**
     * Tandai notifikasi pengingat milik pengguna sebagai sudah dibaca.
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
            ->with('success', 'Pengingat jadwal kontrol ditandai telah dibaca.');
    }

    /**
     * Tandai jadwal kontrol sudah dilaksanakan / selesai.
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
            ->with('success', 'Jadwal kontrol ditandai selesai.');
    }
}
