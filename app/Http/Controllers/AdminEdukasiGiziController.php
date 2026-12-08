<?php

namespace App\Http\Controllers;

use App\Models\EdukasiGizi;
use App\Models\User;
use App\Services\NotifikasiService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminEdukasiGiziController extends Controller
{
    /**
     * Tampilkan Halaman Data Edukasi Gizi (Portal Admin & Faskes).
     * URL: /admin/edukasi-gizi
     */
    public function index(Request $request)
    {
        if (!Auth::check()) {
            return redirect()->route('admin.login')->withErrors([
                'login_error' => 'Silakan masuk ke Portal Admin & Tenaga Kesehatan untuk mengakses Data Edukasi Gizi.',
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

        $isSuperAdmin = method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin();
        $adminName = $user->name ?: 'dr. Siti Nurhaliza, Sp.A';
        $adminEmail = $user->email;
        $adminRole = $isSuperAdmin ? 'Super Administrator' : ($user->role === 'nakes' ? 'Tenaga Kesehatan (Bidan/Dokter)' : 'Administrator Faskes');
        $faskesName = $user->faskes_name ?: 'NutriGrow Health';
        $nipStr = $user->nip_str ?: 'STR-19880412-2023-019';

        Carbon::setLocale('id');
        $now = Carbon::now();
        $tanggalHariIni = $now->translatedFormat('l, j F Y');

        $rows = EdukasiGizi::orderBy('created_at', 'desc')->orderBy('id', 'desc')->get();
        $articles = $rows->map(fn (EdukasiGizi $row) => $this->formatArticleForView($row))->all();

        // Hitung statistik riil dari database
        $totalCount = $rows->count();
        $terbitCount = $rows->where('status', 'terbit')->count();
        $draftCount = $rows->where('status', 'draft')->count();
        $bulanIniCount = EdukasiGizi::whereMonth('created_at', $now->month)
            ->whereYear('created_at', $now->year)
            ->count();

        $praHamilCount = $rows->where('phase', 'pra-hamil')->count();
        $hamilCount = $rows->where('phase', 'hamil')->count();
        $anakCount = $rows->where('phase', 'anak')->count();

        $totalViews = (int) $rows->sum('views');
        $topPhaseNote = 'Belum ada data pembaca';
        if ($totalCount > 0) {
            $phaseTotals = [
                'Pra-Hamil' => $praHamilCount,
                'Hamil' => $hamilCount,
                'Anak & Balita' => $anakCount,
            ];
            arsort($phaseTotals);
            $topPhase = array_key_first($phaseTotals);
            $topCount = $phaseTotals[$topPhase];
            $pct = round(($topCount / $totalCount) * 100);
            $topPhaseNote = "Fase {$topPhase} terbanyak ({$pct}%)";
        }

        $statistics = [
            'total_artikel' => [
                'val' => (string) $totalCount,
                'change' => $bulanIniCount > 0 ? "+{$bulanIniCount} artikel ditambahkan bulan ini" : 'Belum ada artikel baru bulan ini',
                'sub' => 'Koleksi publikasi faskes',
            ],
            'artikel_terbit' => [
                'val' => (string) $terbitCount,
                'note' => 'Aktif di aplikasi NutriGrow Pengguna',
                'sub' => 'Dapat diakses seluruh keluarga sasaran',
            ],
            'draft_disimpan' => [
                'val' => (string) $draftCount,
                'note' => 'Tahap telaah nakes & dokter spesialis',
                'sub' => 'Menunggu verifikasi klinis',
            ],
            'pembaca_bulan_ini' => [
                'val' => number_format($totalViews, 0, ',', '.'),
                'note' => $topPhaseNote,
                'sub' => 'Total pembaca terverifikasi',
            ],
        ];

        $faseCategories = [
            ['key' => 'semua', 'label' => 'Semua Fase', 'count' => $totalCount],
            ['key' => 'pra-hamil', 'label' => 'Pra-Hamil', 'count' => $praHamilCount],
            ['key' => 'hamil', 'label' => 'Hamil', 'count' => $hamilCount],
            ['key' => 'anak', 'label' => 'Anak & Balita', 'count' => $anakCount],
        ];

        return view('DashboardAdmin.edukasi-gizi', compact(
            'adminName',
            'adminEmail',
            'adminRole',
            'faskesName',
            'nipStr',
            'tanggalHariIni',
            'statistics',
            'faseCategories',
            'articles'
        ));
    }

    /**
     * Format model EdukasiGizi ke struktur view & JSON modal.
     */
    private function formatArticleForView(EdukasiGizi $row): array
    {
        Carbon::setLocale('id');
        $phaseConfig = $this->getPhaseConfig($row->phase ?? 'anak');
        $isPublished = $row->status === 'terbit';
        $pubAt = $row->published_at ?: ($isPublished ? $row->created_at : null);

        $imageUrl = $row->image;
        if (empty($imageUrl)) {
            $imageUrl = asset('images/nutrition-food.jpg');
        } elseif (!str_starts_with($imageUrl, 'http://') && !str_starts_with($imageUrl, 'https://')) {
            $imageUrl = asset(ltrim($imageUrl, '/'));
        }

        return [
            'id' => $row->id,
            'title' => $row->title,
            'full_title' => $row->full_title ?: $row->title,
            'read_time' => $row->read_time ?: '5 mnt baca',
            'author' => $row->author ?: 'Tenaga Kesehatan',
            'phase' => $row->phase ?: 'anak',
            'phase_label' => $phaseConfig['label'],
            'phase_icon' => $phaseConfig['icon'],
            'phase_badge' => $phaseConfig['badge'],
            'publish_date' => ($isPublished && $pubAt) ? Carbon::parse($pubAt)->translatedFormat('d M Y') : '-',
            'publish_time' => ($isPublished && $pubAt) ? Carbon::parse($pubAt)->format('H:i') . ' WIB' : 'Belum Terbit',
            'status' => $row->status,
            'status_label' => $isPublished ? 'Terbit' : 'Draft',
            'status_note' => $isPublished ? 'Tampil ke aplikasi' : 'Hanya tim nakes',
            'image' => $imageUrl,
            'views' => $isPublished ? number_format((int) $row->views, 0, ',', '.') : '-',
            'summary' => $row->summary,
        ];
    }

    /**
     * Helper konfigurasi badge dan ikon fase.
     */
    private function getPhaseConfig(string $phase): array
    {
        $configs = [
            'anak' => ['label' => 'Anak', 'icon' => '👶', 'badge' => 'bg-sky-50 text-sky-700 border border-sky-200/60'],
            'hamil' => ['label' => 'Hamil', 'icon' => '🤰', 'badge' => 'bg-pink-50 text-pink-700 border border-pink-200/60'],
            'pra-hamil' => ['label' => 'Pra-Hamil', 'icon' => '💙', 'badge' => 'bg-cyan-50 text-cyan-700 border border-cyan-200/60'],
        ];

        return $configs[$phase] ?? ['label' => 'Umum', 'icon' => '🌿', 'badge' => 'bg-emerald-50 text-emerald-700 border border-emerald-200/60'];
    }

    /**
     * Simpan Artikel Baru.
     */
    public function store(Request $request)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.edukasi.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk data edukasi gizi. Penambahan konten merupakan kewenangan Tenaga Kesehatan.',
            ]);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'phase' => 'required|string|in:pra-hamil,hamil,anak',
            'author' => 'required|string|max:255',
            'read_time' => 'required|string|max:50',
            'status' => 'required|string|in:terbit,draft',
            'summary' => 'required|string|max:1500',
            'image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $imagePath = 'images/nutrition-food.jpg';
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $dest = public_path('images/uploads');
            if (!file_exists($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $imagePath = 'images/uploads/' . $filename;
        }

        $isPublished = $validated['status'] === 'terbit';

        $artikel = EdukasiGizi::create([
            'title' => $validated['title'],
            'full_title' => $validated['title'],
            'phase' => $validated['phase'],
            'author' => $validated['author'],
            'read_time' => $validated['read_time'],
            'status' => $validated['status'],
            'summary' => $validated['summary'],
            'image' => $imagePath,
            'views' => 0,
            'published_at' => $isPublished ? Carbon::now() : null,
            'created_by' => Auth::id(),
        ]);

        // Sinkronkan ke database artikels jika tabel tersedia
        try {
            \App\Models\Artikel::create([
                'title' => $validated['title'],
                'full_title' => $validated['title'],
                'read_time' => $validated['read_time'],
                'author' => $validated['author'],
                'phase' => $phase,
                'category' => $phase === 'anak' ? 'anak' : ($phase === 'hamil' ? 'ibu-hamil' : 'pra-hamil'),
                'publish_date' => $isPublished ? Carbon::now()->translatedFormat('d M Y') : '-',
                'publish_time' => $isPublished ? Carbon::now()->format('H:i') . ' WIB' : 'Belum Terbit',
                'status' => $validated['status'],
                'image' => $imageUrl,
                'views' => $isPublished ? 1 : 0,
                'summary' => $validated['summary'],
                'content' => $validated['summary'],
            ]);
        } catch (\Throwable $e) {
            // Abaikan jika database belum siap
        }

        // PBI-041: Kirim notifikasi artikel edukasi baru jika langsung diterbitkan
        if ($isPublished) {
            \App\Services\NotifikasiService::kirimNotifikasiEdukasiBaru($artikel);
        }

        return redirect()->route('admin.edukasi.index')->with('success', 'Artikel edukasi gizi baru berhasil ditambahkan.');
    }

    /**
     * Perbarui Artikel Edukasi Gizi.
     */
    public function update(Request $request, $id)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.edukasi.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk data edukasi gizi. Pengubahan konten merupakan kewenangan Tenaga Kesehatan.',
            ]);
        }

        $artikel = EdukasiGizi::find($id);
        if (!$artikel) {
            return redirect()->route('admin.edukasi.index')->withErrors(['error' => 'Artikel tidak ditemukan.']);
        }

        $validated = $request->validate([
            'title' => 'required|string|max:255',
            'phase' => 'required|string|in:pra-hamil,hamil,anak',
            'author' => 'required|string|max:255',
            'read_time' => 'required|string|max:50',
            'status' => 'required|string|in:terbit,draft',
            'summary' => 'required|string|max:1500',
            'image' => 'nullable|file|image|mimes:jpeg,png,jpg,webp,gif|max:5120',
        ]);

        $imagePath = $artikel->image;
        if ($request->hasFile('image')) {
            $file = $request->file('image');
            $filename = time() . '_' . uniqid() . '.' . $file->getClientOriginalExtension();
            $dest = public_path('images/uploads');
            if (!file_exists($dest)) {
                mkdir($dest, 0755, true);
            }
            $file->move($dest, $filename);
            $imagePath = 'images/uploads/' . $filename;
        }

        $wasDraft = $artikel->status !== 'terbit';
        $isPublished = $validated['status'] === 'terbit';

        $artikel->update([
            'title' => $validated['title'],
            'full_title' => $validated['title'],
            'phase' => $validated['phase'],
            'author' => $validated['author'],
            'read_time' => $validated['read_time'],
            'status' => $validated['status'],
            'summary' => $validated['summary'],
            'image' => $imagePath,
            'published_at' => ($isPublished && !$artikel->published_at) ? Carbon::now() : $artikel->published_at,
        ]);

        // PBI-041: Kirim notifikasi jika artikel berpindah status menjadi terbit
        if ($wasDraft && $isPublished) {
            NotifikasiService::kirimNotifikasiEdukasiBaru($artikel);
        }

        return redirect()->route('admin.edukasi.index')->with('success', 'Artikel edukasi gizi berhasil diperbarui.');
    }

    /**
     * Hapus Artikel Edukasi Gizi.
     */
    public function destroy($id)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.edukasi.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk data edukasi gizi. Penghapusan konten merupakan kewenangan Tenaga Kesehatan.',
            ]);
        }

        $artikel = EdukasiGizi::find($id);
        if ($artikel) {
            $artikel->delete();
        }

        return redirect()->route('admin.edukasi.index')
            ->with('success', 'Artikel berhasil dihapus dari sistem edukasi gizi.')
            ->with('action', 'delete')
            ->with('deleted', true);
    }

    /**
     * Toggle Status Publikasi Artikel (terbit ↔ draft).
     * URL: POST /admin/edukasi-gizi/{id}/toggle-status
     */
    public function toggleStatus($id)
    {
        if (Auth::check() && method_exists(Auth::user(), 'isSuperAdmin') && Auth::user()->isSuperAdmin()) {
            return redirect()->route('admin.edukasi.index')->withErrors([
                'error' => 'Akun Super Administrator berstatus Lihat-Saja (Read-Only) untuk data edukasi gizi.',
            ]);
        }

        $artikel = EdukasiGizi::find($id);
        if (!$artikel) {
            return redirect()->route('admin.edukasi.index')->withErrors(['error' => 'Artikel tidak ditemukan.']);
        }

        if ($artikel->status === 'terbit') {
            $artikel->status = 'draft';
            $artikel->save();
        } else {
            $artikel->status = 'terbit';
            if (!$artikel->published_at) {
                $artikel->published_at = Carbon::now();
            }
            $artikel->save();

            // PBI-041: Kirim notifikasi saat artikel diterbitkan
            NotifikasiService::kirimNotifikasiEdukasiBaru($artikel);
        }

        $msg = $artikel->status === 'terbit'
            ? 'Artikel berhasil diterbitkan dan kini tampil di aplikasi pengguna.'
            : 'Artikel berhasil disimpan sebagai Draft.';

        return redirect()->route('admin.edukasi.index')->with('success', $msg);
    }
}
