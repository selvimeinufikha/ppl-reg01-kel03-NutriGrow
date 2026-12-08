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
use Illuminate\Support\Collection;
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
     * Tampilkan halaman terpadu Reminder & Daftar Jadwal Pemeriksaan (Kehamilan + Anak)
     * milik pengguna yang login dengan filter tab Semua, Segera, Terlewat, dan Selesai.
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

        $statusTab = $request->query('status', 'semua');
        if (!in_array($statusTab, ['semua', 'segera', 'terlewat', 'selesai'], true)) {
            $statusTab = 'semua';
        }

        // 1. Sinkronkan & kirim pengingat jatuh tempo (Kehamilan H-3 s.d. Hari H, Anak H-1/H-2 sesuai jadwal <= 5 menit)
        $this->pengingatService->sinkronisasiDanKirim($today, $user->id);
        $this->pengingatAnakService->sinkronisasiDanKirim($now, $user->id);

        // 2. Query seluruh jadwal pemeriksaan kehamilan milik user
        $semuaKehamilan = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
            ->where('user_id', $user->id)
            ->orderBy('tgl_kontrol', 'asc')
            ->get();

        $pengingatAktif = $semuaKehamilan
            ->filter(fn (PengingatPemeriksaan $p) => in_array($p->status_pengiriman, ['terkirim', 'dibaca'], true)
                && $p->tgl_mulai_pengingat?->format('Y-m-d') <= $todayDate
                && $p->tgl_kontrol?->format('Y-m-d') >= $todayDate)
            ->values();

        $jadwalMendatang = $semuaKehamilan
            ->filter(fn (PengingatPemeriksaan $p) => $p->status_pengiriman === 'terjadwal'
                && $p->tgl_kontrol?->format('Y-m-d') >= $todayDate)
            ->values();

        $riwayatPengingat = $semuaKehamilan
            ->filter(fn (PengingatPemeriksaan $p) => $p->status_pengiriman === 'selesai'
                || $p->tgl_kontrol?->format('Y-m-d') < $todayDate)
            ->sortByDesc(fn (PengingatPemeriksaan $p) => $p->tgl_kontrol?->format('Y-m-d'))
            ->take(10)
            ->values();

        // 3. Query seluruh jadwal pemeriksaan anak (penimbangan & imunisasi) milik user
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

        $semuaAnakQuery = PengingatAnak::with(['anak', 'pengukuran.nakes'])
            ->where('user_id', $user->id)
            ->orderBy('tgl_kontrol', 'asc')
            ->orderBy('waktu_kontrol', 'asc');
        if ($anakIdFilter !== null) {
            $semuaAnakQuery->where('anak_id', $anakIdFilter);
        }
        $semuaAnak = $semuaAnakQuery->get();

        $pengingatAnakAktif = $semuaAnak
            ->filter(fn (PengingatAnak $a) => in_array($a->status_pengiriman, ['terkirim', 'dibaca'], true)
                && $a->scheduled_notify_at?->lte($now)
                && $a->tgl_kontrol?->format('Y-m-d') >= $todayDate)
            ->values();

        $jadwalAnakMendatang = $semuaAnak
            ->filter(fn (PengingatAnak $a) => $a->status_pengiriman === 'terjadwal'
                && $a->tgl_kontrol?->format('Y-m-d') >= $todayDate)
            ->values();

        $riwayatAnakPengingat = $semuaAnak
            ->filter(fn (PengingatAnak $a) => $a->status_pengiriman === 'selesai'
                || $a->tgl_kontrol?->format('Y-m-d') < $todayDate)
            ->sortByDesc(fn (PengingatAnak $a) => $a->tgl_kontrol?->format('Y-m-d'))
            ->take(10)
            ->values();

        $tampilKehamilan = in_array($kategori, ['semua', 'kehamilan'], true);
        $tampilAnak = in_array($kategori, ['semua', 'anak'], true);

        // 4. Gabungkan seluruh jadwal untuk tab Semua, Segera, Terlewat, Selesai
        $semuaJadwal = $this->bangunDaftarJadwalTerpadu(
            $tampilKehamilan ? $semuaKehamilan : collect(),
            $tampilAnak ? $semuaAnak : collect(),
            $today
        );

        $tabCounts = [
            'semua' => $semuaJadwal->count(),
            'segera' => $semuaJadwal->where('status_tab', 'segera')->count(),
            'terlewat' => $semuaJadwal->where('status_tab', 'terlewat')->count(),
            'selesai' => $semuaJadwal->where('status_tab', 'selesai')->count(),
        ];

        $daftarJadwal = $statusTab === 'semua'
            ? $semuaJadwal
            : $semuaJadwal->where('status_tab', $statusTab)->values();

        $jumlahAktifTampil = ($tampilKehamilan ? $pengingatAktif->count() : 0)
            + ($tampilAnak ? $pengingatAnakAktif->count() : 0);

        $jumlahMendatangTampil = ($tampilKehamilan ? $jadwalMendatang->count() : 0)
            + ($tampilAnak ? $jadwalAnakMendatang->count() : 0);

        $jumlahBelumDibaca = ($tampilKehamilan ? $pengingatAktif->where('status_pengiriman', 'terkirim')->count() : 0)
            + ($tampilAnak ? $pengingatAnakAktif->where('status_pengiriman', 'terkirim')->count() : 0);

        $jadwalTerdekatInfo = $semuaJadwal
            ->where('status_tab', 'segera')
            ->sortBy(fn ($item) => $item['tanggal']->format('Y-m-d'))
            ->first();

        $jadwalTerdekat = $pengingatAktif->first() ?: $jadwalMendatang->first();

        return view('DashboardPengguna.reminder-pemeriksaan.index', compact(
            'user',
            'userName',
            'tanggalHariIni',
            'today',
            'now',
            'kategori',
            'statusTab',
            'tabCounts',
            'daftarJadwal',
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
     * Tampilkan halaman Detail Jadwal Pemeriksaan milik pengguna yang login.
     */
    public function show(string $jenis, int $id): View
    {
        if (!in_array($jenis, ['kehamilan', 'anak'], true)) {
            abort(404);
        }

        $user = Auth::user();
        Carbon::setLocale('id');
        $now = Carbon::now();
        $today = $now->copy()->startOfDay();
        $tanggalHariIni = $now->translatedFormat('l, j F Y');
        $userName = $user ? $user->name : 'Pengguna';

        if ($jenis === 'kehamilan') {
            $record = PengingatPemeriksaan::with(['pemeriksaan.nakes', 'kehamilan'])
                ->where('user_id', $user->id)
                ->findOrFail($id);

            $statusTab = $this->tentukanStatusTab($record->status_pengiriman, $record->tgl_kontrol, $today);
            $jamPeriksa = $record->pemeriksaan?->jam_periksa
                ? $record->pemeriksaan->jam_periksa . ' WIB'
                : '08:00 WIB (Jam Layanan Faskes)';

            $jadwal = [
                'id' => $record->id,
                'jenis' => 'kehamilan',
                'jenis_pemeriksaan' => 'Pemeriksaan Kehamilan (ANC)',
                'sasaran' => $userName . ($record->kehamilan?->gravida ? ' • ' . $record->kehamilan->gravida : ''),
                'rencana_imunisasi' => null,
                'tanggal' => $record->tgl_kontrol,
                'tanggal_formatted' => $record->tgl_kontrol->translatedFormat('l, j F Y'),
                'waktu' => $jamPeriksa,
                'status_tab' => $statusTab,
                'status_pengiriman' => $record->status_pengiriman,
                'label_sisa' => $record->labelWaktuTersisa($today),
                'faskes' => $record->faskes_tujuan ?: ($record->pemeriksaan?->faskes_pemeriksa ?? 'Posyandu / Faskes'),
                'petugas' => $record->nama_pemeriksa ?: ($record->pemeriksaan?->nakes?->name ?? 'Tenaga Kesehatan'),
                'judul' => $record->judul,
                'pesan' => $record->pesan,
                'catatan_klinis' => $record->pemeriksaan?->catatan_klinis,
                'waktu_pengingat' => $record->tgl_mulai_pengingat
                    ? $record->tgl_mulai_pengingat->translatedFormat('j F Y') . ' (H-' . $record->hari_sebelum . ')'
                    : '-',
                'terkirim_at' => $record->terkirim_at,
                'tepat_waktu' => null,
                'rute_baca' => route('reminder-pemeriksaan.baca', $record->id),
                'rute_selesai' => route('reminder-pemeriksaan.selesai', $record->id),
                'rute_rekam' => $record->pemeriksaan_kehamilan_id
                    ? route('pemeriksaan-kehamilan.show', $record->pemeriksaan_kehamilan_id)
                    : null,
                'label_rekam' => 'Lihat Detail Rekam Pemeriksaan Kehamilan',
            ];
        } else {
            $record = PengingatAnak::with(['anak', 'pengukuran.nakes'])
                ->where('user_id', $user->id)
                ->findOrFail($id);

            $statusTab = $this->tentukanStatusTab($record->status_pengiriman, $record->tgl_kontrol, $today);

            $jadwal = [
                'id' => $record->id,
                'jenis' => 'anak',
                'jenis_pemeriksaan' => $record->jenis_layanan ?: 'Penimbangan & Imunisasi Anak',
                'sasaran' => $record->anak?->nama ?? 'Anak',
                'rencana_imunisasi' => $record->rencana_imunisasi,
                'tanggal' => $record->tgl_kontrol,
                'tanggal_formatted' => $record->tgl_kontrol->translatedFormat('l, j F Y'),
                'waktu' => ($record->waktu_kontrol ?: '08:00') . ' WIB',
                'status_tab' => $statusTab,
                'status_pengiriman' => $record->status_pengiriman,
                'label_sisa' => $record->labelWaktuTersisa($today),
                'faskes' => $record->faskes_tujuan ?: 'Posyandu / Puskesmas',
                'petugas' => $record->nama_pemeriksa ?: ($record->pengukuran?->nakes?->name ?? 'Tenaga Kesehatan'),
                'judul' => $record->judul,
                'pesan' => $record->pesan,
                'catatan_klinis' => $record->pengukuran?->catatan_klinis,
                'waktu_pengingat' => $record->scheduled_notify_at
                    ? $record->scheduled_notify_at->translatedFormat('j M Y, H:i') . ' WIB (H-' . $record->hari_sebelum . ')'
                    : '-',
                'terkirim_at' => $record->terkirim_at,
                'tepat_waktu' => $record->tepatWaktuSla(),
                'rute_baca' => route('reminder-pemeriksaan.anak.baca', $record->id),
                'rute_selesai' => route('reminder-pemeriksaan.anak.selesai', $record->id),
                'rute_rekam' => $record->anak_id
                    ? route('tumbuh-kembang.index', ['anak_id' => $record->anak_id])
                    : null,
                'label_rekam' => 'Lihat Riwayat Tumbuh Kembang Anak',
            ];
        }

        return view('DashboardPengguna.reminder-pemeriksaan.detail', compact(
            'user',
            'userName',
            'tanggalHariIni',
            'today',
            'jadwal'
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

    private function tentukanStatusTab(string $statusPengiriman, Carbon $tglKontrol, Carbon $today): string
    {
        if ($statusPengiriman === 'selesai') {
            return 'selesai';
        }

        return $tglKontrol->copy()->startOfDay()->lt($today) ? 'terlewat' : 'segera';
    }

    private function bangunDaftarJadwalTerpadu(Collection $kehamilans, Collection $anaks, Carbon $today): Collection
    {
        $items = collect();

        foreach ($kehamilans as $item) {
            $statusTab = $this->tentukanStatusTab($item->status_pengiriman, $item->tgl_kontrol, $today);
            $jamPeriksa = $item->pemeriksaan?->jam_periksa
                ? $item->pemeriksaan->jam_periksa . ' WIB'
                : '08:00 WIB';

            $items->push([
                'id' => $item->id,
                'jenis' => 'kehamilan',
                'jenis_pemeriksaan' => 'Pemeriksaan Kehamilan (ANC)',
                'sasaran' => 'Ibu Hamil' . ($item->kehamilan?->gravida ? ' (' . $item->kehamilan->gravida . ')' : ''),
                'rencana_imunisasi' => null,
                'tanggal' => $item->tgl_kontrol,
                'tanggal_formatted' => $item->tgl_kontrol->translatedFormat('l, j F Y'),
                'waktu' => $jamPeriksa,
                'status_tab' => $statusTab,
                'status_pengiriman' => $item->status_pengiriman,
                'label_sisa' => $item->labelWaktuTersisa($today),
                'faskes' => $item->faskes_tujuan ?: ($item->pemeriksaan?->faskes_pemeriksa ?? 'Posyandu / Faskes'),
                'petugas' => $item->nama_pemeriksa ?: ($item->pemeriksaan?->nakes?->name ?? 'Tenaga Kesehatan'),
                'waktu_pengingat' => $item->tgl_mulai_pengingat?->translatedFormat('j F Y') . ' (H-' . $item->hari_sebelum . ')',
                'detail_url' => route('reminder-pemeriksaan.jadwal.show', ['jenis' => 'kehamilan', 'id' => $item->id]),
            ]);
        }

        foreach ($anaks as $item) {
            $statusTab = $this->tentukanStatusTab($item->status_pengiriman, $item->tgl_kontrol, $today);

            $items->push([
                'id' => $item->id,
                'jenis' => 'anak',
                'jenis_pemeriksaan' => $item->jenis_layanan ?: 'Penimbangan & Imunisasi Anak',
                'sasaran' => $item->anak?->nama ?? 'Anak',
                'rencana_imunisasi' => $item->rencana_imunisasi,
                'tanggal' => $item->tgl_kontrol,
                'tanggal_formatted' => $item->tgl_kontrol->translatedFormat('l, j F Y'),
                'waktu' => ($item->waktu_kontrol ?: '08:00') . ' WIB',
                'status_tab' => $statusTab,
                'status_pengiriman' => $item->status_pengiriman,
                'label_sisa' => $item->labelWaktuTersisa($today),
                'faskes' => $item->faskes_tujuan ?: 'Posyandu / Puskesmas',
                'petugas' => $item->nama_pemeriksa ?: ($item->pengukuran?->nakes?->name ?? 'Tenaga Kesehatan'),
                'waktu_pengingat' => $item->scheduled_notify_at?->translatedFormat('j M Y, H:i') . ' WIB (H-' . $item->hari_sebelum . ')',
                'detail_url' => route('reminder-pemeriksaan.jadwal.show', ['jenis' => 'anak', 'id' => $item->id]),
            ]);
        }

        return $items
            ->sortBy(function (array $row) {
                $priority = match ($row['status_tab']) {
                    'segera' => 0,
                    'terlewat' => 1,
                    default => 2,
                };

                return $priority . '|' . $row['tanggal']->format('Y-m-d');
            })
            ->values();
    }
}
