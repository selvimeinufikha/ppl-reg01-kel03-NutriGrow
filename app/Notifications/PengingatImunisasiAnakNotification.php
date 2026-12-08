<?php

namespace App\Notifications;

use App\Models\PengingatAnak;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengingatImunisasiAnakNotification extends Notification
{
    use Queueable;

    public function __construct(public PengingatAnak $pengingat)
    {
    }

    public function via(object $notifiable): array
    {
        return ['database'];
    }

    public function toArray(object $notifiable): array
    {
        return [
            'kategori' => 'pengingat_anak',
            'pengingat_anak_id' => $this->pengingat->id,
            'anak_id' => $this->pengingat->anak_id,
            'riwayat_tumbuh_kembang_id' => $this->pengingat->riwayat_tumbuh_kembang_id,
            'jenis_layanan' => $this->pengingat->jenis_layanan,
            'rencana_imunisasi' => $this->pengingat->rencana_imunisasi,
            'judul' => $this->pengingat->judul,
            'pesan' => $this->pengingat->pesan,
            'tgl_kontrol' => $this->pengingat->tgl_kontrol?->format('Y-m-d'),
            'waktu_kontrol' => $this->pengingat->waktu_kontrol,
            'scheduled_notify_at' => $this->pengingat->scheduled_notify_at?->toIso8601String(),
            'faskes_tujuan' => $this->pengingat->faskes_tujuan,
            'nama_pemeriksa' => $this->pengingat->nama_pemeriksa,
        ];
    }
}
