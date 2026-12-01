<?php

namespace App\Console\Commands;

use App\Services\PengingatPemeriksaanService;
use Illuminate\Console\Command;

class KirimPengingatPemeriksaanCommand extends Command
{
    protected $signature = 'pengingat:kirim-pemeriksaan';

    protected $description = 'Ambil jadwal kontrol kehamilan dari data pemeriksaan dan kirim notifikasi pengingat yang jatuh tempo sebelum jadwal kontrol tiba.';

    public function handle(PengingatPemeriksaanService $service): int
    {
        $terkirim = $service->sinkronisasiDanKirim();
        $this->info("Sinkronisasi jadwal selesai. {$terkirim} notifikasi pengingat dikirim.");

        return self::SUCCESS;
    }
}
