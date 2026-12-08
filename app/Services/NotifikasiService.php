<?php

namespace App\Services;

use App\Models\Anak;
use App\Models\EdukasiGizi;
use App\Models\Notifikasi;
use App\Models\PemeriksaanKehamilan;
use App\Models\RiwayatTumbuhKembang;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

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

    /**
     * Evaluasi hasil penilaian risiko stunting/gizi anak dan kirim notifikasi belum dibaca
     * ke orang tua apabila terdeteksi risiko (PBI-041 AC #1 & #2).
     */
    public static function evaluasiDanKirimNotifikasiRisikoStunting(
        RiwayatTumbuhKembang $riwayat,
        ?array $giziData = null
    ): ?Notifikasi {
        if (!Schema::hasTable('notifikasis')) {
            return null;
        }

        $anak = $riwayat->relationLoaded('anak') ? $riwayat->anak : $riwayat->anak()->first();
        if (!$anak || empty($anak->user_id)) {
            return null;
        }

        // Ambil hasil penilaian risiko stunting dari StatusGiziCalculator jika belum diberikan
        if ($giziData === null) {
            $tglLahir = $anak->tanggal_lahir
                ? $anak->tanggal_lahir->format('Y-m-d')
                : Carbon::today()->format('Y-m-d');
            $tglUkur = $riwayat->tanggal_pemeriksaan
                ? Carbon::parse($riwayat->tanggal_pemeriksaan)->format('Y-m-d')
                : Carbon::today()->format('Y-m-d');

            $umurData = StatusGiziCalculator::hitungUmur($tglLahir, $tglUkur);
            $giziData = StatusGiziCalculator::hitungStatusGizi(
                $umurData['bulan'],
                (float) $riwayat->berat_badan,
                (float) $riwayat->tinggi_badan,
                (string) ($anak->jenis_kelamin ?? 'Perempuan')
            );
        }

        $kategoriTbu = $giziData['kategori_tb_u'] ?? '';
        $kategoriBbu = $giziData['kategori_bb_u'] ?? '';
        $statusType = $giziData['status_type'] ?? ($riwayat->status_type ?? 'normal');

        $isStuntingRisk = in_array($kategoriTbu, ['pendek', 'sangat_pendek'], true)
            || in_array($kategoriBbu, ['gizi_buruk', 'gizi_kurang'], true)
            || in_array($statusType, ['danger', 'warning'], true);

        if (!$isStuntingRisk) {
            return null;
        }

        Carbon::setLocale('id');
        $tglUkur = $riwayat->tanggal_pemeriksaan
            ? Carbon::parse($riwayat->tanggal_pemeriksaan)
            : Carbon::today();
        $tglUkurFormatted = $tglUkur->translatedFormat('d F Y');

        // Hindari duplikasi notifikasi risiko untuk anak & tanggal pemeriksaan yang sama
        $sudahAda = Notifikasi::where('user_id', $anak->user_id)
            ->where('anak_id', $anak->id)
            ->where('jenis', Notifikasi::JENIS_RISIKO_STUNTING)
            ->whereDate('jadwal_kontrol_tanggal', $tglUkur->format('Y-m-d'))
            ->exists();

        if ($sudahAda) {
            return null;
        }

        $statusLabel = $giziData['status_pertumbuhan'] ?? $riwayat->status_pertumbuhan ?? 'Risiko Stunting / Perlu Pantauan';
        $rekomendasi = $giziData['rekomendasi'] ?? 'Segera konsultasikan dengan tenaga kesehatan Posyandu atau Puskesmas.';
        $zTb = $giziData['z_score_tb_u'] ?? '-';
        $zBb = $giziData['z_score_bb_u'] ?? '-';

        $tautan = Route::has('tumbuh-kembang.index')
            ? route('tumbuh-kembang.index', ['anak_id' => $anak->id])
            : null;

        return Notifikasi::create([
            'user_id' => $anak->user_id,
            'anak_id' => $anak->id,
            'jenis' => Notifikasi::JENIS_RISIKO_STUNTING,
            'judul' => "Peringatan Risiko Stunting: {$anak->nama}",
            'pesan' => "Penilaian pertumbuhan {$anak->nama} pada {$tglUkurFormatted} mendeteksi {$statusLabel} (TB/U: {$zTb}, BB/U: {$zBb}). {$rekomendasi}",
            'tautan' => $tautan,
            'jadwal_kontrol_tanggal' => $tglUkur->format('Y-m-d'),
            'is_read' => false,
        ]);
    }

    /**
     * Sinkronkan penilaian risiko stunting terbaru untuk seluruh anak milik orang tua.
     */
    public static function sinkronkanNotifikasiRisikoStuntingUntukUser(int $userId): int
    {
        if (!Schema::hasTable('notifikasis') || !Schema::hasTable('anaks') || !Schema::hasTable('riwayat_tumbuh_kembang')) {
            return 0;
        }

        $anaks = Anak::where('user_id', $userId)->get();
        $created = 0;

        foreach ($anaks as $anak) {
            $latestRiwayat = RiwayatTumbuhKembang::where('anak_id', $anak->id)
                ->orderBy('tanggal_pemeriksaan', 'desc')
                ->orderBy('id', 'desc')
                ->first();

            if ($latestRiwayat) {
                $latestRiwayat->setRelation('anak', $anak);
                if (self::evaluasiDanKirimNotifikasiRisikoStunting($latestRiwayat)) {
                    $created++;
                }
            }
        }

        return $created;
    }

    /**
     * Kirim notifikasi belum dibaca kepada orang tua balita saat artikel edukasi baru diterbitkan (PBI-041).
     */
    public static function kirimNotifikasiEdukasiBaru(EdukasiGizi $artikel): int
    {
        if (!Schema::hasTable('notifikasis') || $artikel->status !== 'terbit') {
            return 0;
        }

        $phaseLabel = match ($artikel->phase) {
            'anak' => 'Anak & Balita',
            'hamil' => 'Ibu Hamil',
            'pra-hamil' => 'Pra-Hamil',
            default => 'Kesehatan Keluarga',
        };

        $ringkasan = Str::limit(trim((string) $artikel->summary), 120);
        $tautan = Route::has('dashboard.pengguna')
            ? route('dashboard.pengguna') . '#edukasi-gizi'
            : null;

        $penerimas = User::where('role', 'user')
            ->where(function ($q) {
                $q->where('status', 'active')->orWhereNull('status');
            })
            ->get(['id']);

        $createdCount = 0;

        foreach ($penerimas as $user) {
            $sudahAda = Notifikasi::where('user_id', $user->id)
                ->where('edukasi_gizi_id', $artikel->id)
                ->where('jenis', Notifikasi::JENIS_EDUKASI_BARU)
                ->exists();

            if ($sudahAda) {
                continue;
            }

            Notifikasi::create([
                'user_id' => $user->id,
                'edukasi_gizi_id' => $artikel->id,
                'jenis' => Notifikasi::JENIS_EDUKASI_BARU,
                'judul' => "Edukasi Gizi Baru: {$artikel->title}",
                'pesan' => "Artikel edukasi topik \"{$artikel->title}\" (Kategori: {$phaseLabel}) telah terbit. {$ringkasan}",
                'tautan' => $tautan,
                'is_read' => false,
            ]);

            $createdCount++;
        }

        return $createdCount;
    }
}
