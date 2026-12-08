<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengingatAnak extends Model
{
    use HasFactory;

    public const SLA_MAX_DELAY_SECONDS = 300; // 5 menit

    protected $table = 'pengingat_anaks';

    protected $fillable = [
        'user_id',
        'anak_id',
        'riwayat_tumbuh_kembang_id',
        'jenis_layanan',
        'rencana_imunisasi',
        'tgl_kontrol',
        'waktu_kontrol',
        'scheduled_notify_at',
        'hari_sebelum',
        'faskes_tujuan',
        'nama_pemeriksa',
        'judul',
        'pesan',
        'status_pengiriman',
        'terkirim_at',
        'delay_detik',
        'dibaca_at',
    ];

    protected function casts(): array
    {
        return [
            'tgl_kontrol' => 'date',
            'scheduled_notify_at' => 'datetime',
            'terkirim_at' => 'datetime',
            'dibaca_at' => 'datetime',
            'hari_sebelum' => 'integer',
            'delay_detik' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function anak(): BelongsTo
    {
        return $this->belongsTo(Anak::class, 'anak_id');
    }

    public function pengukuran(): BelongsTo
    {
        return $this->belongsTo(RiwayatTumbuhKembang::class, 'riwayat_tumbuh_kembang_id');
    }

    public function sisaHariDari(?Carbon $acuan = null): int
    {
        $base = ($acuan ? $acuan->copy() : Carbon::now())->startOfDay();
        $target = Carbon::parse($this->tgl_kontrol)->startOfDay();

        return (int) $base->diffInDays($target, false);
    }

    public function labelWaktuTersisa(?Carbon $acuan = null): string
    {
        $days = $this->sisaHariDari($acuan);

        if ($days === 0) {
            return 'Hari Ini';
        }
        if ($days === 1) {
            return 'Besok (H-1)';
        }
        if ($days > 1) {
            return "{$days} Hari Lagi (H-{$days})";
        }

        return 'Sudah Lewat';
    }

    public function tepatWaktuSla(): bool
    {
        return $this->delay_detik !== null && $this->delay_detik <= self::SLA_MAX_DELAY_SECONDS;
    }
}
