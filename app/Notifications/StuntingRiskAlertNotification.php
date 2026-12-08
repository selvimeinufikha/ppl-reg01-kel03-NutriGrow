<?php

namespace App\Notifications;

use App\Models\Anak;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class StuntingRiskAlertNotification extends Notification
{
    use Queueable;

    public Anak $anak;
    public array $assessment;

    public function __construct(Anak $anak, array $assessment)
    {
        $this->anak       = $anak;
        $this->assessment = $assessment;
    }

    /**
     * Saluran pengiriman notifikasi.
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * Payload notifikasi yang disimpan ke basis data.
     */
    public function toArray(object $notifiable): array
    {
        $peringatan = $this->assessment['peringatan'] ?? [];
        $kategoriKey = $this->assessment['kategori_key'] ?? 'waspada';

        return [
            'jenis'            => 'peringatan_risiko_stunting',
            'anak_id'          => $this->anak->id,
            'anak_nama'        => $this->anak->nama,
            'kategori_key'     => $kategoriKey,
            'kategori_label'   => $this->assessment['kategori_label'] ?? 'Waspada',
            'level'            => $peringatan['level'] ?? ($kategoriKey === 'risiko_tinggi' ? 'tinggi' : 'sedang'),
            'judul'            => $peringatan['judul'] ?? "Peringatan Risiko Stunting ({$this->anak->nama})",
            'pesan'            => $peringatan['pesan'] ?? ($this->assessment['deskripsi_ringkasan'] ?? ''),
            'alasan_ringkas'   => $this->assessment['alasan_penilaian']['ringkasan'] ?? '',
            'layanan_url'      => $peringatan['tautan_layanan_url'] ?? route('layanan-kesehatan.index', ['anak_id' => $this->anak->id, 'kategori' => $kategoriKey]),
            'detail_url'       => route('risiko-stunting.detail', ['anak' => $this->anak->id]),
            'peringatan_dini'  => $this->assessment['keterangan_peringatan_dini']['judul'] ?? 'Hasil ini merupakan peringatan dini, bukan diagnosis medis.',
        ];
    }
}
