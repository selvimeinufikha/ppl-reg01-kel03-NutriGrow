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
    public const JENIS_RISIKO_STUNTING = 'risiko_stunting';
    public const JENIS_EDUKASI_BARU = 'edukasi_baru';

    protected $table = 'notifikasis';

    protected $fillable = [
        'user_id',
        'pemeriksaan_kehamilan_id',
        'anak_id',
        'edukasi_gizi_id',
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
     * Relasi ke data anak terkait (PBI-041).
     */
    public function anak(): BelongsTo
    {
        return $this->belongsTo(Anak::class, 'anak_id');
    }

    /**
     * Relasi ke artikel edukasi gizi terkait (PBI-041).
     */
    public function edukasiGizi(): BelongsTo
    {
        return $this->belongsTo(EdukasiGizi::class, 'edukasi_gizi_id');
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
     * Tandai notifikasi ini sebagai belum dibaca.
     */
    public function tandaiBelumDibaca(): void
    {
        if ($this->is_read || $this->read_at !== null) {
            $this->update([
                'is_read' => false,
                'read_at' => null,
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
            self::JENIS_RISIKO_STUNTING => 'Risiko Stunting',
            self::JENIS_EDUKASI_BARU => 'Edukasi Baru',
            default => 'Informasi Kesehatan',
        };
    }
}
