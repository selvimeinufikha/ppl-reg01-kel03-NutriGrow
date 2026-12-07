<?php

namespace App\Http\Controllers;

use App\Models\Notifikasi;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class NotifikasiController extends Controller
{
    /**
     * Tampilkan halaman daftar notifikasi pengguna (PBI-040, PBI-041, PBI-042).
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
        $searchQuery = trim((string) $request->query('q', ''));

        $notifikasis = collect();
        $unreadCount = 0;
        $readCount = 0;
        $totalCount = 0;

        if ($user && Schema::hasTable('notifikasis')) {
            // Evaluasi otomatis jadwal kontrol mendekat (PBI-040) dan risiko stunting terbaru (PBI-041)
            NotifikasiService::sinkronkanNotifikasiJadwalKontrolUntukUser((int) $user->id);
            NotifikasiService::sinkronkanNotifikasiRisikoStuntingUntukUser((int) $user->id);

            $baseQuery = Notifikasi::untukUser((int) $user->id);
            $totalCount = (clone $baseQuery)->count();
            $unreadCount = (clone $baseQuery)->belumDibaca()->count();
            $readCount = max(0, $totalCount - $unreadCount);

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

            if ($searchQuery !== '') {
                $listQuery->where(function ($q) use ($searchQuery) {
                    $q->where('judul', 'like', "%{$searchQuery}%")
                        ->orWhere('pesan', 'like', "%{$searchQuery}%");
                });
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
            'readCount',
            'totalCount',
            'statusFilter',
            'jenisFilter',
            'searchQuery'
        ));
    }

    /**
     * Buka detail satu notifikasi dan ubah statusnya menjadi sudah dibaca (PBI-042 AC #2).
     * URL: GET /notifikasi/{id}
     */
    public function show(int $id): View|JsonResponse
    {
        $user = Auth::user();
        Carbon::setLocale('id');

        $notifikasi = Notifikasi::with(['anak', 'edukasiGizi', 'pemeriksaanKehamilan'])
            ->where('user_id', $user->id)
            ->findOrFail($id);

        // AC #2: Membuka notifikasi otomatis mengubah statusnya menjadi sudah dibaca
        $notifikasi->tandaiDibaca();
        $notifikasi->refresh();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'data' => $notifikasi,
            ]);
        }

        $userName = $user ? $user->name : 'Pengguna';
        $userId = $user ? 'NGW-' . str_pad($user->id, 5, '0', STR_PAD_LEFT) . '-JKT' : '-';
        $tanggalHariIni = Carbon::now()->translatedFormat('l, j F Y');

        return view('DashboardPengguna.notifikasi.show', compact(
            'user',
            'userName',
            'userId',
            'tanggalHariIni',
            'notifikasi'
        ));
    }

    /**
     * Tandai satu notifikasi milik pengguna sebagai sudah dibaca.
     */
    public function tandaiDibaca(int $id): RedirectResponse|JsonResponse
    {
        $notifikasi = Notifikasi::where('user_id', Auth::id())->findOrFail($id);
        $notifikasi->tandaiDibaca();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'is_read' => true,
                'data' => $notifikasi->fresh(),
            ]);
        }

        return redirect()->back()->with('success', 'Notifikasi telah ditandai sebagai sudah dibaca.');
    }

    /**
     * Tandai satu notifikasi milik pengguna sebagai belum dibaca.
     */
    public function tandaiBelumDibaca(int $id): RedirectResponse|JsonResponse
    {
        $notifikasi = Notifikasi::where('user_id', Auth::id())->findOrFail($id);
        $notifikasi->tandaiBelumDibaca();

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'is_read' => false,
                'data' => $notifikasi->fresh(),
            ]);
        }

        return redirect()->back()->with('success', 'Notifikasi dikembalikan ke status belum dibaca.');
    }

    /**
     * Ubah status baca notifikasi (sudah dibaca <-> belum dibaca).
     */
    public function toggleStatus(int $id): RedirectResponse|JsonResponse
    {
        $notifikasi = Notifikasi::where('user_id', Auth::id())->findOrFail($id);
        if ($notifikasi->is_read) {
            $notifikasi->tandaiBelumDibaca();
            $message = 'Notifikasi dikembalikan ke status belum dibaca.';
        } else {
            $notifikasi->tandaiDibaca();
            $message = 'Notifikasi telah ditandai sebagai sudah dibaca.';
        }

        if (request()->wantsJson() || request()->ajax()) {
            return response()->json([
                'success' => true,
                'is_read' => $notifikasi->fresh()->is_read,
                'message' => $message,
            ]);
        }

        return redirect()->back()->with('success', $message);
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

        return redirect()->back()->with('success', 'Semua notifikasi telah ditandai sebagai sudah dibaca.');
    }
}
