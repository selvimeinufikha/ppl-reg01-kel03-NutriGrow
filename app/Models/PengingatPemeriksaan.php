<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengingatPemeriksaan extends Model
{
    use HasFactory;

    protected $table = 'pengingat_pemeriksaans';

    protected $fillable = [
        'user_id',
        'pemeriksaan_kehamilan_id',
        'kehamilan_id',
        'tgl_kontrol',
        'tgl_mulai_pengingat',
        'hari_sebelum',
        'faskes_tujuan',
        'nama_pemeriksa',
        'judul',
        'pesan',
        'status_pengiriman',
        'terkirim_at',
        'dibaca_at',
    ];

    protected function casts(): array
    {
        return [
            'tgl_kontrol' => 'date',
            'tgl_mulai_pengingat' => 'date',
            'hari_sebelum' => 'integer',
            'terkirim_at' => 'datetime',
            'dibaca_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function pemeriksaan(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanKehamilan::class, 'pemeriksaan_kehamilan_id');
    }

    public function kehamilan(): BelongsTo
    {
        return $this->belongsTo(Kehamilan::class, 'kehamilan_id');
    }

    /**
     * Hitung sisa hari menuju jadwal kontrol dari tanggal acuan.
     */
    public function sisaHariDari(?Carbon $acuan = null): int
    {
        $base = ($acuan ? $acuan->copy() : Carbon::now())->startOfDay();
        $target = Carbon::parse($this->tgl_kontrol)->startOfDay();

        return (int) $base->diffInDays($target, false);
    }

    /**
     * Label sisa waktu ramah pengguna sebelum jadwal kontrol tiba.
     */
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
}
