<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\PengingatAnak;
use App\Models\RiwayatTumbuhKembang;
use App\Notifications\PengingatImunisasiAnakNotification;
use Carbon\Carbon;

class PengingatAnakService
{
    public const DEFAULT_WAKTU_KONTROL = '08:00';
    public const HARI_SEBELUM_PENIMBANGAN = 1;
    public const HARI_SEBELUM_IMUNISASI = 2;

    /**
     * Tentukan jeda hari pengingat berdasarkan jenis layanan anak (Penimbangan H-1, Imunisasi H-2).
     */
    public function tentukanHariSebelum(string $jenisLayanan, ?string $rencanaImunisasi = null): int
    {
        $hasImunisasi = str_contains(strtolower($jenisLayanan), 'imunisasi')
            || (!empty($rencanaImunisasi) && trim($rencanaImunisasi) !== '-');

        return $hasImunisasi ? self::HARI_SEBELUM_IMUNISASI : self::HARI_SEBELUM_PENIMBANGAN;
    }

    /**
     * Hitung timestamp pengingat dijadwalkan (datetime) sebelum tanggal & jam kontrol anak tiba.
     * Jika jadwal kontrol kurang dari H-1/H-2 dari waktu pencatatan, pengingat dijadwalkan seketika.
     */
    public function hitungWaktuPengingat(
        Carbon $tglKontrol,
        string $waktuKontrol = self::DEFAULT_WAKTU_KONTROL,
        int $hariSebelum = self::HARI_SEBELUM_IMUNISASI,
        ?Carbon $waktuAcuan = null
    ): Carbon {
        $waktuBersih = preg_match('/^\d{2}:\d{2}$/', trim($waktuKontrol))
            ? trim($waktuKontrol)
            : self::DEFAULT_WAKTU_KONTROL;

        $jadwalKontrol = Carbon::parse($tglKontrol->format('Y-m-d') . ' ' . $waktuBersih . ':00');
        $scheduledAt = $jadwalKontrol->copy()->subDays(max(1, $hariSebelum));

        $now = ($waktuAcuan ? $waktuAcuan->copy() : Carbon::now());
        if ($scheduledAt->lt($now)) {
            $scheduledAt = $now->copy()->lte($jadwalKontrol) ? $now->copy() : $jadwalKontrol->copy();
        }

        return $scheduledAt;
    }

    /**
     * Ambil jadwal pemeriksaan anak dari catatan pengukuran & sinkronkan ke tabel pengingat_anaks.
     */
    public function sinkronisasiUntukPengukuran(
        RiwayatTumbuhKembang $riwayat,
        ?Carbon $waktuAcuan = null
    ): ?PengingatAnak {
        $riwayat->loadMissing(['anak', 'nakes']);
        $anak = $riwayat->anak;

        if (!$anak || empty($anak->user_id) || empty($riwayat->tgl_kontrol_berikutnya)) {
            PengingatAnak::where('riwayat_tumbuh_kembang_id', $riwayat->id)
                ->where('status_pengiriman', '!=', 'selesai')
                ->delete();

            return null;
        }

        Carbon::setLocale('id');

        $tglKontrol = Carbon::parse($riwayat->tgl_kontrol_berikutnya)->startOfDay();
        $waktuKontrol = !empty($riwayat->waktu_kontrol_berikutnya)
            && preg_match('/^\d{2}:\d{2}$/', trim((string) $riwayat->waktu_kontrol_berikutnya))
            ? trim((string) $riwayat->waktu_kontrol_berikutnya)
            : self::DEFAULT_WAKTU_KONTROL;

        $jenisLayanan = !empty($riwayat->jenis_layanan_berikutnya)
            ? trim((string) $riwayat->jenis_layanan_berikutnya)
            : (!empty($riwayat->rencana_imunisasi) ? 'Penimbangan & Imunisasi' : 'Penimbangan Posyandu');

        $rencanaImunisasi = !empty($riwayat->rencana_imunisasi) ? trim((string) $riwayat->rencana_imunisasi) : null;
        $hariSebelum = $this->tentukanHariSebelum($jenisLayanan, $rencanaImunisasi);

        $faskesTujuan = $riwayat->faskes_label !== '-' ? $riwayat->faskes_label : 'Posyandu / Puskesmas';
        $namaPemeriksa = $riwayat->nama_nakes ?: ($riwayat->nakes?->name ?? 'Tenaga Kesehatan');
        $tglKontrolFormatted = $tglKontrol->translatedFormat('l, j F Y');

        $infoImunisasi = $rencanaImunisasi ? " (Vaksin: {$rencanaImunisasi})" : '';
        $catatan = $riwayat->catatan_klinis ? ' Catatan petugas: ' . $riwayat->catatan_klinis : '';

        $judul = "Pengingat {$jenisLayanan} Anak: {$anak->nama}";
        $pesan = "Jadwal {$jenisLayanan} untuk {$anak->nama}{$infoImunisasi} pada {$tglKontrolFormatted} pukul {$waktuKontrol} WIB di {$faskesTujuan} bersama {$namaPemeriksa}.{$catatan}";

        $existing = PengingatAnak::where('riwayat_tumbuh_kembang_id', $riwayat->id)->first();
        if ($existing) {
            $jadwalBerubah = $existing->tgl_kontrol?->format('Y-m-d') !== $tglKontrol->format('Y-m-d')
                || $existing->waktu_kontrol !== $waktuKontrol
                || $existing->jenis_layanan !== $jenisLayanan
                || $existing->rencana_imunisasi !== $rencanaImunisasi;

            $status = $existing->status_pengiriman;
            $terkirimAt = $existing->terkirim_at;
            $delayDetik = $existing->delay_detik;
            $dibacaAt = $existing->dibaca_at;
            $scheduledNotifyAt = $existing->scheduled_notify_at;

            if ($jadwalBerubah || !$scheduledNotifyAt) {
                $scheduledNotifyAt = $this->hitungWaktuPengingat($tglKontrol, $waktuKontrol, $hariSebelum, $waktuAcuan);
                if ($status !== 'selesai') {
                    $status = 'terjadwal';
                    $terkirimAt = null;
                    $delayDetik = null;
                    $dibacaAt = null;
                }
            }

            $existing->update([
                'user_id' => $anak->user_id,
                'anak_id' => $anak->id,
                'jenis_layanan' => $jenisLayanan,
                'rencana_imunisasi' => $rencanaImunisasi,
                'tgl_kontrol' => $tglKontrol->format('Y-m-d'),
                'waktu_kontrol' => $waktuKontrol,
                'scheduled_notify_at' => $scheduledNotifyAt,
                'hari_sebelum' => $hariSebelum,
                'faskes_tujuan' => $faskesTujuan,
                'nama_pemeriksa' => $namaPemeriksa,
                'judul' => $judul,
                'pesan' => $pesan,
                'status_pengiriman' => $status,
                'terkirim_at' => $terkirimAt,
                'delay_detik' => $delayDetik,
                'dibaca_at' => $dibacaAt,
            ]);

            return $existing;
        }

        $scheduledNotifyAt = $this->hitungWaktuPengingat($tglKontrol, $waktuKontrol, $hariSebelum, $waktuAcuan);

        return PengingatAnak::create([
            'user_id' => $anak->user_id,
            'anak_id' => $anak->id,
            'riwayat_tumbuh_kembang_id' => $riwayat->id,
            'jenis_layanan' => $jenisLayanan,
            'rencana_imunisasi' => $rencanaImunisasi,
            'tgl_kontrol' => $tglKontrol->format('Y-m-d'),
            'waktu_kontrol' => $waktuKontrol,
            'scheduled_notify_at' => $scheduledNotifyAt,
            'hari_sebelum' => $hariSebelum,
            'faskes_tujuan' => $faskesTujuan,
            'nama_pemeriksa' => $namaPemeriksa,
            'judul' => $judul,
            'pesan' => $pesan,
            'status_pengiriman' => 'terjadwal',
        ]);
    }

    /**
     * Sinkronkan seluruh jadwal kontrol anak yang tercatat (opsional per user_id).
     */
    public function sinkronisasiSemuaJadwal(?int $userId = null, ?Carbon $waktuAcuan = null): int
    {
        $query = RiwayatTumbuhKembang::with(['anak', 'nakes'])
            ->whereNotNull('tgl_kontrol_berikutnya');

        if ($userId !== null) {
            $anakIds = Anak::where('user_id', $userId)->pluck('id');
            if ($anakIds->isEmpty()) {
                return 0;
            }
            $query->whereIn('anak_id', $anakIds);
        }

        $count = 0;
        foreach ($query->get() as $riwayat) {
            if ($this->sinkronisasiUntukPengukuran($riwayat, $waktuAcuan)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Kirim notifikasi pengingat anak yang waktunya sudah tiba (scheduled_notify_at <= sekarang)
     * dan catat delay pengiriman aktual terhadap waktu jadwalnya.
     */
    public function kirimPengingatJatuhTempo(?Carbon $waktuAcuan = null, ?int $userId = null): int
    {
        $now = ($waktuAcuan ? $waktuAcuan->copy() : Carbon::now());
        $todayDate = $now->copy()->startOfDay()->format('Y-m-d');

        $query = PengingatAnak::with(['user', 'anak'])
            ->where('status_pengiriman', 'terjadwal')
            ->where('scheduled_notify_at', '<=', $now->format('Y-m-d H:i:s'))
            ->whereDate('tgl_kontrol', '>=', $todayDate);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $terkirim = 0;
        foreach ($query->get() as $pengingat) {
            if (!$pengingat->user) {
                continue;
            }

            $delayDetik = max(0, (int) $pengingat->scheduled_notify_at->diffInSeconds($now, false));

            $pengingat->user->notify(new PengingatImunisasiAnakNotification($pengingat));
            $pengingat->update([
                'status_pengiriman' => 'terkirim',
                'terkirim_at' => $now,
                'delay_detik' => $delayDetik,
            ]);

            $terkirim++;
        }

        return $terkirim;
    }

    /**
     * Sinkronisasi jadwal kontrol anak lalu kirim seluruh pengingat yang sudah jatuh tempo.
     */
    public function sinkronisasiDanKirim(?Carbon $waktuAcuan = null, ?int $userId = null): int
    {
        $this->sinkronisasiSemuaJadwal($userId, $waktuAcuan);

        return $this->kirimPengingatJatuhTempo($waktuAcuan, $userId);
    }
}
