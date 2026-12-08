<?php

namespace App\Console\Commands;

use App\Services\PengingatAnakService;
use Illuminate\Console\Command;

class KirimPengingatAnakCommand extends Command
{
    protected $signature = 'pengingat:kirim-anak';

    protected $description = 'Sinkronkan jadwal kontrol penimbangan & imunisasi anak serta kirim notifikasi tepat waktu (<= 5 menit).';

    public function handle(PengingatAnakService $service): int
    {
        $sent = $service->sinkronisasiDanKirim();

        $this->info("Pengingat penimbangan & imunisasi anak terkirim: {$sent}.");

        return self::SUCCESS;
    }
}
