<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * Tampilkan halaman daftar notifikasi Ibu Hamil & Keluarga (PBI-040).
     * URL: GET /notifikasi
     */
    public function index(Request $request): View
    {
        $user = Auth::user();
        Carbon::setLocale('id');

        $userName = $user ? $user->name : 'Pengguna';
        $userId = $user ? 'NGW-' . str_pad($user->id, 5, '0', STR_PAD_LEFT) . '-JKT' : '-';
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        $statusFilter = (string) $request->query('status', 'semua');
        $jenisFilter = (string) $request->query('jenis', 'semua');

        $notifikasis = collect();
        $unreadCount = 0;
        $totalCount = 0;

        if ($user && Schema::hasTable('notifikasis')) {
            // Evaluasi otomatis jadwal kontrol mendekat (PBI-040) dan risiko stunting terbaru (PBI-041)
            NotifikasiService::sinkronkanNotifikasiJadwalKontrolUntukUser((int) $user->id);
            NotifikasiService::sinkronkanNotifikasiRisikoStuntingUntukUser((int) $user->id);

            $baseQuery = Notifikasi::untukUser((int) $user->id);
            $totalCount = (clone $baseQuery)->count();
            $unreadCount = (clone $baseQuery)->belumDibaca()->count();

            $listQuery = (clone $baseQuery)
                ->with(['anak', 'edukasiGizi'])
                ->orderBy('created_at', 'desc')
                ->orderBy('id', 'desc');

            if ($statusFilter === 'belum_dibaca') {
                $listQuery->where('is_read', false);
            } elseif ($statusFilter === 'dibaca') {
                $listQuery->where('is_read', true);
            }

            if (in_array($jenisFilter, [
                Notifikasi::JENIS_HASIL_PEMERIKSAAN,
                Notifikasi::JENIS_JADWAL_KONTROL,
                Notifikasi::JENIS_RISIKO_STUNTING,
                Notifikasi::JENIS_EDUKASI_BARU,
            ], true)) {
                $listQuery->where('jenis', $jenisFilter);
            }

            $notifikasis = $listQuery->get();
        }

        return view('DashboardPengguna.notifikasi.index', compact(
            'user',
            'userName',
            'userId',
            'tanggalHariIni',
            'notifikasis',
            'unreadCount',
            'totalCount',
            'statusFilter',
            'jenisFilter'
        ));
    }

    /**
     * Tandai satu notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function tandaiDibaca(int $id): RedirectResponse
    {
        $notifikasi = Notifikasi::where('user_id', Auth::id())->findOrFail($id);
        $notifikasi->tandaiDibaca();

        return redirect()->back()->with('success', 'Notifikasi telah ditandai sebagai dibaca.');
    }

    /**
     * Tandai seluruh notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function tandaiSemuaDibaca(): RedirectResponse
    {
        Notifikasi::where('user_id', Auth::id())
            ->where('is_read', false)
            ->update([
                'is_read' => true,
                'read_at' => now(),
            ]);

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai sebagai dibaca.');
    }
}
