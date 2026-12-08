<?php

namespace App\Notifications;

use App\Models\PengingatPemeriksaan;
use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class PengingatKontrolKehamilanNotification extends Notification
{
    use Queueable;

    public function __construct(public PengingatPemeriksaan $pengingat)
    {
    }

    /**
     * Saluran pengiriman notifikasi pengingat.
     *
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Payload notifikasi yang disimpan ke tabel notifications.
     *
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        Carbon::setLocale('id');

        return [
            'pengingat_id' => $this->pengingat->id,
            'pemeriksaan_kehamilan_id' => $this->pengingat->pemeriksaan_kehamilan_id,
            'tgl_kontrol' => $this->pengingat->tgl_kontrol?->format('Y-m-d'),
            'tgl_kontrol_formatted' => $this->pengingat->tgl_kontrol
                ? Carbon::parse($this->pengingat->tgl_kontrol)->translatedFormat('l, j F Y')
                : '-',
            'faskes_tujuan' => $this->pengingat->faskes_tujuan ?: 'Posyandu / Faskes',
            'nama_pemeriksa' => $this->pengingat->nama_pemeriksa ?: 'Tenaga Kesehatan',
            'judul' => $this->pengingat->judul,
            'pesan' => $this->pengingat->pesan,
        ];
    }
}
