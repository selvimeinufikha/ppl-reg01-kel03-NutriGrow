<?php

namespace App\Services;

use App\Models\PemeriksaanKehamilan;
use App\Models\PengingatPemeriksaan;
use App\Notifications\PengingatKontrolKehamilanNotification;
use Carbon\Carbon;

class PengingatPemeriksaanService
{
    public const DEFAULT_HARI_SEBELUM = 3;

    /**
     * Hitung tanggal mulai tampilnya pengingat sebelum jadwal kontrol tiba (default H-3).
     * Jika jarak ke jadwal kontrol kurang dari H-3, pengingat aktif mulai tanggal pemeriksaan dicatat.
     */
    public function hitungTanggalMulaiPengingat(
        Carbon $tglKontrol,
        ?Carbon $tglPeriksa = null,
        int $hariSebelum = self::DEFAULT_HARI_SEBELUM
    ): Carbon {
        $kontrolDay = $tglKontrol->copy()->startOfDay();
        $mulai = $kontrolDay->copy()->subDays(max(1, $hariSebelum));

        if ($tglPeriksa) {
            $periksaDay = $tglPeriksa->copy()->startOfDay();
            if ($mulai->lt($periksaDay)) {
                $mulai = $periksaDay;
            }
        }

        if ($mulai->gt($kontrolDay)) {
            $mulai = $kontrolDay;
        }

        return $mulai;
    }

    /**
     * Ambil jadwal kontrol dari satu data pemeriksaan dan sinkronkan ke tabel pengingat.
     */
    public function sinkronisasiUntukPemeriksaan(
        PemeriksaanKehamilan $pemeriksaan,
        int $hariSebelum = self::DEFAULT_HARI_SEBELUM
    ): ?PengingatPemeriksaan {
        if (empty($pemeriksaan->tgl_kontrol_berikutnya)) {
            PengingatPemeriksaan::where('pemeriksaan_kehamilan_id', $pemeriksaan->id)
                ->where('status_pengiriman', '!=', 'selesai')
                ->delete();

            return null;
        }

        $pemeriksaan->loadMissing(['nakes', 'kehamilan']);
        Carbon::setLocale('id');

        $tglKontrol = Carbon::parse($pemeriksaan->tgl_kontrol_berikutnya)->startOfDay();
        $tglPeriksa = $pemeriksaan->tgl_periksa ? Carbon::parse($pemeriksaan->tgl_periksa)->startOfDay() : null;
        $tglMulai = $this->hitungTanggalMulaiPengingat($tglKontrol, $tglPeriksa, $hariSebelum);

        $faskesTujuan = $pemeriksaan->faskes_label !== '-' ? $pemeriksaan->faskes_label : 'Posyandu / Faskes';
        $namaPemeriksa = $pemeriksaan->nakes?->name ?? 'Tenaga Kesehatan';
        $tglKontrolFormatted = $tglKontrol->translatedFormat('l, j F Y');

        $catatanRingkas = $pemeriksaan->catatan_klinis
            ? ' Catatan petugas: ' . $pemeriksaan->catatan_klinis
            : '';

        $judul = 'Pengingat Kontrol Pemeriksaan Kehamilan';
        $pesan = "Jadwal kontrol kehamilan Anda berikutnya ditetapkan pada {$tglKontrolFormatted} di {$faskesTujuan} bersama {$namaPemeriksa}.{$catatanRingkas}";

        $existing = PengingatPemeriksaan::where('pemeriksaan_kehamilan_id', $pemeriksaan->id)->first();
        if ($existing) {
            $tglKontrolBerubah = $existing->tgl_kontrol?->format('Y-m-d') !== $tglKontrol->format('Y-m-d');
            $status = $existing->status_pengiriman;
            $terkirimAt = $existing->terkirim_at;
            $dibacaAt = $existing->dibaca_at;

            if ($tglKontrolBerubah && $status !== 'selesai') {
                $status = 'terjadwal';
                $terkirimAt = null;
                $dibacaAt = null;
            }

            $existing->update([
                'user_id' => $pemeriksaan->user_id,
                'kehamilan_id' => $pemeriksaan->kehamilan_id,
                'tgl_kontrol' => $tglKontrol->format('Y-m-d'),
                'tgl_mulai_pengingat' => $tglMulai->format('Y-m-d'),
                'hari_sebelum' => $hariSebelum,
                'faskes_tujuan' => $faskesTujuan,
                'nama_pemeriksa' => $namaPemeriksa,
                'judul' => $judul,
                'pesan' => $pesan,
                'status_pengiriman' => $status,
                'terkirim_at' => $terkirimAt,
                'dibaca_at' => $dibacaAt,
            ]);

            return $existing;
        }

        return PengingatPemeriksaan::create([
            'user_id' => $pemeriksaan->user_id,
            'pemeriksaan_kehamilan_id' => $pemeriksaan->id,
            'kehamilan_id' => $pemeriksaan->kehamilan_id,
            'tgl_kontrol' => $tglKontrol->format('Y-m-d'),
            'tgl_mulai_pengingat' => $tglMulai->format('Y-m-d'),
            'hari_sebelum' => $hariSebelum,
            'faskes_tujuan' => $faskesTujuan,
            'nama_pemeriksa' => $namaPemeriksa,
            'judul' => $judul,
            'pesan' => $pesan,
            'status_pengiriman' => 'terjadwal',
        ]);
    }

    /**
     * Ambil semua jadwal kontrol berikutnya dari data pemeriksaan (opsional per user_id) dan sinkronkan.
     */
    public function sinkronisasiSemuaJadwal(?int $userId = null): int
    {
        $query = PemeriksaanKehamilan::with(['nakes', 'kehamilan'])
            ->whereNotNull('tgl_kontrol_berikutnya');

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $count = 0;
        foreach ($query->get() as $pemeriksaan) {
            if ($this->sinkronisasiUntukPemeriksaan($pemeriksaan)) {
                $count++;
            }
        }

        return $count;
    }

    /**
     * Kirim notifikasi pengingat untuk jadwal kontrol yang sudah memasuki waktu pengingat (sebelum jadwal tiba).
     */
    public function kirimPengingatJatuhTempo(?Carbon $tanggalAcuan = null, ?int $userId = null): int
    {
        $acuan = ($tanggalAcuan ? $tanggalAcuan->copy() : Carbon::now())->startOfDay();
        $acuanDate = $acuan->format('Y-m-d');

        $query = PengingatPemeriksaan::with('user')
            ->where('status_pengiriman', 'terjadwal')
            ->whereDate('tgl_mulai_pengingat', '<=', $acuanDate)
            ->whereDate('tgl_kontrol', '>=', $acuanDate);

        if ($userId !== null) {
            $query->where('user_id', $userId);
        }

        $sentCount = 0;
        foreach ($query->get() as $pengingat) {
            $pengingat->update([
                'status_pengiriman' => 'terkirim',
                'terkirim_at' => Carbon::now(),
            ]);

            if ($pengingat->user) {
                $pengingat->user->notify(new PengingatKontrolKehamilanNotification($pengingat));
            }

            $sentCount++;
        }

        return $sentCount;
    }

    /**
     * Sinkronkan jadwal kontrol dari data pemeriksaan dan kirim notifikasi pengingat yang jatuh tempo.
     */
    public function sinkronisasiDanKirim(?Carbon $tanggalAcuan = null, ?int $userId = null): int
    {
        $this->sinkronisasiSemuaJadwal($userId);

        return $this->kirimPengingatJatuhTempo($tanggalAcuan, $userId);
    }
}
