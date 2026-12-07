<?php

namespace App\Services;

use App\Models\Notifikasi;
use App\Models\PemeriksaanKehamilan;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;

class NotifikasiService
{
    /**
     * Buat notifikasi belum dibaca ketika Tenaga Kesehatan menyimpan hasil pemeriksaan baru.
     * PBI-040 AC #1 & #2.
     */
    public static function kirimNotifikasiHasilPemeriksaan(PemeriksaanKehamilan $pemeriksaan): ?Notifikasi
    {
        if (!Schema::hasTable('notifikasis') || empty($pemeriksaan->user_id)) {
            return null;
        }

        Carbon::setLocale('id');

        $tglPeriksaFormatted = $pemeriksaan->tgl_periksa
            ? Carbon::parse($pemeriksaan->tgl_periksa)->translatedFormat('d F Y')
            : Carbon::now()->translatedFormat('d F Y');

        $faskes = $pemeriksaan->faskes_label !== '-'
            ? $pemeriksaan->faskes_label
            : 'Puskesmas / Posyandu';

        $risiko = $pemeriksaan->kesimpulan_risiko ?: 'Normal';
        $usiaMinggu = (int) ($pemeriksaan->usia_gestasi_minggu ?? 0);

        $pesan = "Hasil pemeriksaan kehamilan tanggal {$tglPeriksaFormatted} (Usia kehamilan {$usiaMinggu} minggu) di {$faskes} telah disimpan. Kondisi: {$risiko}.";

        if ($pemeriksaan->tgl_kontrol_berikutnya) {
            $tglKontrol = Carbon::parse($pemeriksaan->tgl_kontrol_berikutnya)->translatedFormat('d F Y');
            $pesan .= " Jadwal kontrol berikutnya: {$tglKontrol}.";
        }

        $tautan = Route::has('pemeriksaan-kehamilan.show')
            ? route('pemeriksaan-kehamilan.show', $pemeriksaan->id)
            : route('dashboard.pengguna') . '#pemeriksaan-kehamilan';

        $notifikasi = Notifikasi::create([
            'user_id' => $pemeriksaan->user_id,
            'pemeriksaan_kehamilan_id' => $pemeriksaan->id,
            'jenis' => Notifikasi::JENIS_HASIL_PEMERIKSAAN,
            'judul' => 'Hasil Pemeriksaan Kehamilan Baru',
            'pesan' => $pesan,
            'tautan' => $tautan,
            'jadwal_kontrol_tanggal' => $pemeriksaan->tgl_kontrol_berikutnya,
            'is_read' => false,
        ]);

        // Sekaligus cek jika jadwal kontrol berikutnya sudah mendekat (H-3 s/d Hari H)
        if ($pemeriksaan->tgl_kontrol_berikutnya) {
            self::sinkronkanNotifikasiJadwalKontrolUntukUser((int) $pemeriksaan->user_id);
        }

        return $notifikasi;
    }

    /**
     * Periksa jadwal kontrol kehamilan yang mendekat (Hari H s/d H+hariMenjelang)
     * dan buat notifikasi belum dibaca secara otomatis tanpa duplikasi.
     * PBI-040 AC #1 & #2.
     */
    public static function sinkronkanNotifikasiJadwalKontrolUntukUser(int $userId, int $hariMenjelang = 3): int
    {
        if (!Schema::hasTable('notifikasis') || !Schema::hasTable('pemeriksaan_kehamilans')) {
            return 0;
        }

        Carbon::setLocale('id');
        $today = Carbon::today();
        $batasAkhir = $today->copy()->addDays($hariMenjelang);

        $pemeriksaansMendekat = PemeriksaanKehamilan::with('nakes')
            ->where('user_id', $userId)
            ->whereNotNull('tgl_kontrol_berikutnya')
            ->whereDate('tgl_kontrol_berikutnya', '>=', $today->format('Y-m-d'))
            ->whereDate('tgl_kontrol_berikutnya', '<=', $batasAkhir->format('Y-m-d'))
            ->orderBy('tgl_kontrol_berikutnya', 'asc')
            ->get();

        $createdCount = 0;

        foreach ($pemeriksaansMendekat as $pemeriksaan) {
            $tglKontrol = Carbon::parse($pemeriksaan->tgl_kontrol_berikutnya)->startOfDay();
            $tglKontrolStr = $tglKontrol->format('Y-m-d');

            $sudahAda = Notifikasi::where('user_id', $userId)
                ->where('pemeriksaan_kehamilan_id', $pemeriksaan->id)
                ->where('jenis', Notifikasi::JENIS_JADWAL_KONTROL)
                ->whereDate('jadwal_kontrol_tanggal', $tglKontrolStr)
                ->exists();

            if ($sudahAda) {
                continue;
            }

            $sisaHari = (int) $today->diffInDays($tglKontrol, false);
            $sisaHariLabel = match (true) {
                $sisaHari === 0 => 'Hari Ini',
                $sisaHari === 1 => 'Besok (1 Hari Lagi)',
                default => "{$sisaHari} Hari Lagi",
            };

            $tglFormatted = $tglKontrol->translatedFormat('l, d F Y');
            $faskes = $pemeriksaan->faskes_label !== '-'
                ? $pemeriksaan->faskes_label
                : 'Puskesmas / Posyandu';

            $tautan = Route::has('pemeriksaan-kehamilan.index')
                ? route('pemeriksaan-kehamilan.index')
                : route('dashboard.pengguna') . '#reminder-pemeriksaan';

            Notifikasi::create([
                'user_id' => $userId,
                'pemeriksaan_kehamilan_id' => $pemeriksaan->id,
                'jenis' => Notifikasi::JENIS_JADWAL_KONTROL,
                'judul' => "Jadwal Kontrol Kehamilan Mendekat ({$sisaHariLabel})",
                'pesan' => "Pengingat kontrol kehamilan Anda dijadwalkan pada {$tglFormatted} di {$faskes}. Mohon siapkan Buku KIA dan hadir sesuai jadwal.",
                'tautan' => $tautan,
                'jadwal_kontrol_tanggal' => $tglKontrolStr,
                'is_read' => false,
            ]);

            $createdCount++;
        }

        return $createdCount;
    }
}
