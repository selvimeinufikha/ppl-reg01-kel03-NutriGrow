<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notifikasi extends Model
{
    use HasFactory;

    public const JENIS_HASIL_PEMERIKSAAN = 'hasil_pemeriksaan';
    public const JENIS_JADWAL_KONTROL = 'jadwal_kontrol';

    protected $table = 'notifikasis';

    protected $fillable = [
        'user_id',
        'pemeriksaan_kehamilan_id',
        'jenis',
        'judul',
        'pesan',
        'tautan',
        'jadwal_kontrol_tanggal',
        'is_read',
        'read_at',
    ];

    protected function casts(): array
    {
        return [
            'is_read' => 'boolean',
            'read_at' => 'datetime',
            'jadwal_kontrol_tanggal' => 'date',
        ];
    }

    /**
     * Relasi ke akun pengguna (Ibu Hamil).
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Relasi ke data pemeriksaan kehamilan terkait.
     */
    public function pemeriksaanKehamilan(): BelongsTo
    {
        return $this->belongsTo(PemeriksaanKehamilan::class, 'pemeriksaan_kehamilan_id');
    }

    /**
     * Scope notifikasi milik pengguna tertentu.
     */
    public function scopeUntukUser($query, int $userId)
    {
        return $query->where('user_id', $userId);
    }

    /**
     * Scope notifikasi yang belum dibaca.
     */
    public function scopeBelumDibaca($query)
    {
        return $query->where('is_read', false);
    }

    /**
     * Tandai notifikasi ini sebagai sudah dibaca.
     */
    public function tandaiDibaca(): void
    {
        if (!$this->is_read) {
            $this->update([
                'is_read' => true,
                'read_at' => now(),
            ]);
        }
    }

    /**
     * Label kategori notifikasi yang ramah dibaca pengguna.
     */
    public function getJenisLabelAttribute(): string
    {
        return match ($this->jenis) {
            self::JENIS_JADWAL_KONTROL => 'Jadwal Kontrol',
            self::JENIS_HASIL_PEMERIKSAAN => 'Hasil Pemeriksaan',
            default => 'Informasi Kesehatan',
        };
    }
}
